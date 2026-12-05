<?php

declare(strict_types=1);

namespace app\tests\Unit\Services;

use app\components\clock\FixedClock;
use app\models\catalog\Category;
use app\models\catalog\CategoryPromotion;
use app\models\shared\DateRange;
use app\models\shared\Percent;
use app\services\CategoryTree;
use app\tests\Support\Repository\InMemoryCategoryRepository;
use Codeception\Test\Unit;
use DateTimeImmutable;
use UnexpectedValueException;

/**
 * Tree used in tests:
 *
 *   nutrition
 *   └── protein (10%)
 *       ├── whey
 *       └── plant-protein (20%, hidden)
 *   sale (25%, from 2026-12-20)
 */
final class CategoryTreeTest extends Unit
{
    private CategoryTree $tree;
    private DateTimeImmutable $now;

    protected function _before(): void
    {
        $december = DateRange::fromStrings('2026-12-01', '2026-12-31');

        $this->tree = new CategoryTree(new InMemoryCategoryRepository(
            new Category('nutrition', 'Спортивное питание'),
            new Category('protein', 'Протеин', 'nutrition', false, new CategoryPromotion(Percent::of(10), $december)),
            new Category('whey', 'Сывороточный протеин', 'protein'),
            new Category(
                'plant-protein',
                'Растительный протеин',
                'protein',
                true,
                new CategoryPromotion(Percent::of(20), $december),
            ),
            new Category(
                'sale',
                'Распродажа',
                null,
                false,
                new CategoryPromotion(Percent::of(25), DateRange::fromStrings('2026-12-20', '2027-01-10')),
            ),
        ));
        $this->now = FixedClock::at('2026-12-05 12:00')->now();
    }

    public function testLineageStartsWithCategoryAndGoesUp(): void
    {
        $ids = array_map(static fn (Category $c): string => $c->id, $this->tree->lineage('whey'));

        $this->assertSame(['whey', 'protein', 'nutrition'], $ids);
    }

    public function testPromotionIsInheritedByNestedCategory(): void
    {
        $promotions = $this->tree->activePromotions(['whey'], $this->now);

        $this->assertSame(['protein'], array_keys($promotions));
    }

    public function testHiddenCategoryGivesNoPromotionButParentStillDoes(): void
    {
        $promotions = $this->tree->activePromotions(['plant-protein'], $this->now);

        $this->assertSame(['protein'], array_keys($promotions));
    }

    public function testCollectsPromotionsFromSeveralCategoriesWithoutDuplicates(): void
    {
        $promotions = $this->tree->activePromotions(
            ['whey', 'plant-protein', 'sale'],
            FixedClock::at('2026-12-25')->now(),
        );

        $this->assertSame(['protein', 'sale'], array_keys($promotions));
    }

    public function testInactivePromotionsAreSkipped(): void
    {
        $this->assertSame([], $this->tree->activePromotions(['sale'], $this->now));
    }

    public function testUnknownCategoryFails(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->tree->lineage('missing');
    }

    public function testCycleIsDetected(): void
    {
        $tree = new CategoryTree(new InMemoryCategoryRepository(
            new Category('a', 'A', 'b'),
            new Category('b', 'B', 'a'),
        ));

        $this->expectException(UnexpectedValueException::class);

        $tree->lineage('a');
    }
}
