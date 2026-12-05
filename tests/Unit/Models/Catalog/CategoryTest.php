<?php

declare(strict_types=1);

namespace app\tests\Unit\Models\Catalog;

use app\components\clock\FixedClock;
use app\models\catalog\Category;
use app\models\catalog\CategoryPromotion;
use app\models\shared\DateRange;
use app\models\shared\Percent;
use Codeception\Test\Unit;

final class CategoryTest extends Unit
{
    // Акция категории действует только в свой период.
    public function testPromotionWorksWithinItsPeriod(): void
    {
        $category = $this->category(promotion: $this->promotion(10, '2026-12-01', '2026-12-31'));

        $this->assertNotNull($category->activePromotionOn(FixedClock::at('2026-12-05')->now()));
        $this->assertNull($category->activePromotionOn(FixedClock::at('2027-01-01')->now()));
    }

    // Скрытая категория не даёт свою акцию даже в период её действия.
    public function testHiddenCategoryGivesNoPromotion(): void
    {
        $category = $this->category(hidden: true, promotion: $this->promotion(10, '2026-12-01', '2026-12-31'));

        $this->assertNull($category->activePromotionOn(FixedClock::at('2026-12-05')->now()));
    }

    // Акция с нулевым процентом считается недействующей.
    public function testZeroPercentPromotionIsInactive(): void
    {
        $category = $this->category(promotion: $this->promotion(0, '2026-12-01', '2026-12-31'));

        $this->assertNull($category->activePromotionOn(FixedClock::at('2026-12-05')->now()));
    }

    // Категория без акции ничего не даёт; категория без родителя — корневая.
    public function testCategoryWithoutPromotion(): void
    {
        $this->assertNull($this->category()->activePromotionOn(FixedClock::at('2026-12-05')->now()));
        $this->assertTrue($this->category()->isRoot());
    }

    private function category(bool $hidden = false, ?CategoryPromotion $promotion = null): Category
    {
        return new Category('protein', 'Протеин', null, $hidden, $promotion);
    }

    private function promotion(int $percent, string $from, string $to): CategoryPromotion
    {
        return new CategoryPromotion(Percent::of($percent), DateRange::fromStrings($from, $to));
    }
}
