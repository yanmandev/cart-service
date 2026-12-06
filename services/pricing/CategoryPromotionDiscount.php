<?php

declare(strict_types=1);

namespace app\services\pricing;

use app\models\cart\DiscountType;
use app\models\cart\result\AppliedDiscount;
use app\models\catalog\Product;
use app\services\CategoryTree;

/**
 * Акция категории. Из всех действующих акций категорий товара и их предков берётся
 * одна — с наибольшим процентом: акции категорий между собой не суммируются.
 */
final class CategoryPromotionDiscount implements DiscountInterface
{
    public function __construct(private readonly CategoryTree $categoryTree)
    {
    }

    public function discountFor(Product $product, PricingContext $context): ?AppliedDiscount
    {
        $best = null;
        $promotions = $this->categoryTree->activePromotions($product->categoryIds, $context->moment);

        foreach ($promotions as $categoryId => $promotion) {
            // При равных процентах остаётся первая найденная акция — результат не зависит от случая.
            if ($best === null || $promotion->percent->greaterThan($best->percent)) {
                $best = new AppliedDiscount(DiscountType::CategoryPromotion, $promotion->percent, (string) $categoryId);
            }
        }

        return $best;
    }
}
