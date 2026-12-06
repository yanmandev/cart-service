<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\components\api\ApiController;
use app\components\clock\ClockInterface;
use app\models\catalog\Product;
use app\repositories\CategoryRepositoryInterface;
use app\repositories\LegalEntityRepositoryInterface;
use app\repositories\ProductRepositoryInterface;
use app\services\pricing\CategoryPromotionDiscount;
use app\services\pricing\PricingContext;
use yii\base\Module;

/**
 * Каталог для витрины: GET /api/products
 *
 * Для каждого товара — продавец, видимые категории и акция категории, которая действует сейчас.
 */
final class ProductController extends ApiController
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        string $id,
        Module $module,
        private readonly ProductRepositoryInterface $products,
        private readonly CategoryRepositoryInterface $categories,
        private readonly LegalEntityRepositoryInterface $legalEntities,
        private readonly CategoryPromotionDiscount $categoryPromotion,
        private readonly ClockInterface $clock,
        array $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    protected function verbs(): array
    {
        return [
            'index' => ['GET'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function actionIndex(): array
    {
        $context = new PricingContext($this->clock->now());

        return array_values(array_map(
            fn (Product $product): array => $this->productToArray($product, $context),
            $this->products->all(),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function productToArray(Product $product, PricingContext $context): array
    {
        $promotion = $this->categoryPromotion->discountFor($product, $context);
        $categories = [];

        foreach ($product->categoryIds as $categoryId) {
            $category = $this->categories->find($categoryId);

            if ($category !== null && !$category->hidden) {
                $categories[] = ['id' => $category->id, 'name' => $category->name];
            }
        }

        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->price->toRubles(),
            'legalEntity' => [
                'id' => $product->legalEntityId,
                'name' => $this->legalEntities->find($product->legalEntityId)?->name,
            ],
            'categories' => $categories,
            // Акция категории, если она действует сейчас; итоговая цена всё равно считается в /api/cart/calculate.
            'promotion' => $promotion === null ? null : [
                'percent' => $promotion->percent->toNumber(),
                'categoryId' => $promotion->source,
                'categoryName' => $this->categories->find((string) $promotion->source)?->name,
            ],
        ];
    }
}
