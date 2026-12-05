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
 * Дерево категорий в тестах:
 *
 *   nutrition
 *   └── protein (10%)
 *       ├── whey
 *       └── plant-protein (20%, скрыта)
 *   sale (25%, с 2026-12-20)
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

    // Цепочка категорий идёт от самой категории вверх до корня.
    public function testLineageStartsWithCategoryAndGoesUp(): void
    {
        $ids = array_map(static fn (Category $c): string => $c->id, $this->tree->lineage('whey'));

        $this->assertSame(['whey', 'protein', 'nutrition'], $ids);
    }

    // Акция родителя распространяется на вложенную категорию.
    public function testPromotionIsInheritedByNestedCategory(): void
    {
        $promotions = $this->tree->activePromotions(['whey'], $this->now);

        $this->assertSame(['protein'], array_keys($promotions));
    }

    // Скрытая категория не даёт свою акцию, но акция родителя продолжает действовать.
    public function testHiddenCategoryGivesNoPromotionButParentStillDoes(): void
    {
        $promotions = $this->tree->activePromotions(['plant-protein'], $this->now);

        $this->assertSame(['protein'], array_keys($promotions));
    }

    // Акции нескольких категорий товара собираются без дублей общего родителя.
    public function testCollectsPromotionsFromSeveralCategoriesWithoutDuplicates(): void
    {
        $promotions = $this->tree->activePromotions(
            ['whey', 'plant-protein', 'sale'],
            FixedClock::at('2026-12-25')->now(),
        );

        $this->assertSame(['protein', 'sale'], array_keys($promotions));
    }

    // Акции вне своего периода не попадают в результат.
    public function testInactivePromotionsAreSkipped(): void
    {
        $this->assertSame([], $this->tree->activePromotions(['sale'], $this->now));
    }

    // Неизвестная категория — исключение.
    public function testUnknownCategoryFails(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->tree->lineage('missing');
    }

    // Зацикленное дерево категорий обнаруживается, а не уводит в бесконечный цикл.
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
