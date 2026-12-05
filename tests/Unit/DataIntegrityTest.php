<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\components\clock\FixedClock;
use app\repositories\CategoryRepositoryInterface;
use app\repositories\LegalEntityRepositoryInterface;
use app\repositories\ProductRepositoryInterface;
use app\repositories\PromoCodeRepositoryInterface;
use app\repositories\SettingsRepositoryInterface;
use app\services\CategoryTree;
use Codeception\Test\Unit;
use Yii;

/**
 * Проверяет реальные файлы data/, которые идут с сервисом: они загружаются и все ссылки в них находятся.
 */
final class DataIntegrityTest extends Unit
{
    // Реальные файлы data/ загружаются, все ссылки между товарами, категориями и юрлицами находятся.
    public function testAllReferencesResolve(): void
    {
        $products = Yii::$container->get(ProductRepositoryInterface::class);
        $categories = Yii::$container->get(CategoryRepositoryInterface::class);
        $legalEntities = Yii::$container->get(LegalEntityRepositoryInterface::class);
        $settings = Yii::$container->get(SettingsRepositoryInterface::class)->get();
        $tree = new CategoryTree($categories);

        $this->assertNotEmpty($products->all());
        $this->assertCount(2, $legalEntities->all(), 'The shop has two legal entities.');
        $legalEntities->deliveryOperator();

        foreach ($categories->all() as $category) {
            $tree->lineage($category->id);
        }

        foreach ($products->all() as $product) {
            $this->assertNotNull($legalEntities->find($product->legalEntityId), $product->id);

            foreach ($product->categoryIds as $categoryId) {
                $this->assertNotNull($categories->find($categoryId), $product->id . ' → ' . $categoryId);
            }
        }

        $this->assertNotNull($products->find($settings->giftProductId), 'Gift product exists.');
    }

    // Демо-данные дают ожидаемые акции и промокоды на 5 декабря 2026.
    public function testDemoScenarios(): void
    {
        $categories = Yii::$container->get(CategoryRepositoryInterface::class);
        $promoCodes = Yii::$container->get(PromoCodeRepositoryInterface::class);
        $tree = new CategoryTree($categories);
        $december5 = FixedClock::at('2026-12-05 12:00')->now();

        // Акция «protein» доходит до вложенной «whey».
        $this->assertSame(['protein'], array_keys($tree->activePromotions(['whey'], $december5)));
        // Скрытая «plant-protein» не даёт свои 20%, а 10% родителя действуют.
        $this->assertSame(['protein'], array_keys($tree->activePromotions(['plant-protein'], $december5)));
        // Новогодняя распродажа 5 декабря ещё не началась.
        $this->assertSame(['protein'], array_keys($tree->activePromotions(['whey', 'new-year-sale'], $december5)));

        $this->assertFalse($promoCodes->findByCode('BLACKFRIDAY')?->isValidOn($december5));
        $this->assertTrue($promoCodes->findByCode('winter10')?->isValidOn($december5));
    }
}
