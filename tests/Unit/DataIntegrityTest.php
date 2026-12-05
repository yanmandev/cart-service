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
 * Checks the real data/ files shipped with the service: they load and all references resolve.
 */
final class DataIntegrityTest extends Unit
{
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

    public function testDemoScenarios(): void
    {
        $categories = Yii::$container->get(CategoryRepositoryInterface::class);
        $promoCodes = Yii::$container->get(PromoCodeRepositoryInterface::class);
        $tree = new CategoryTree($categories);
        $december5 = FixedClock::at('2026-12-05 12:00')->now();

        // Promotion of "protein" reaches nested "whey".
        $this->assertSame(['protein'], array_keys($tree->activePromotions(['whey'], $december5)));
        // Hidden "plant-protein" gives no own 20%, parent's 10% still works.
        $this->assertSame(['protein'], array_keys($tree->activePromotions(['plant-protein'], $december5)));
        // New year sale has not started yet on December 5.
        $this->assertSame(['protein'], array_keys($tree->activePromotions(['whey', 'new-year-sale'], $december5)));

        $this->assertFalse($promoCodes->findByCode('BLACKFRIDAY')?->isValidOn($december5));
        $this->assertTrue($promoCodes->findByCode('winter10')?->isValidOn($december5));
    }
}
