<?php

declare(strict_types=1);

namespace app\services\pricing;

use app\models\cart\result\LineResult;
use app\models\catalog\Product;

/**
 * Считает строку корзины: применяет скидки по очереди, каждую — к уже сниженной цене,
 * затем округляет цену за единицу до рубля и умножает на количество.
 *
 * Порядок скидок задаётся порядком правил в конструкторе (см. config/container.php):
 * акция категории → скидка покупателю → промокод.
 */
final class LinePricer
{
    /** @var list<DiscountInterface> */
    private readonly array $discounts;

    public function __construct(DiscountInterface ...$discounts)
    {
        $this->discounts = array_values($discounts);
    }

    public function price(Product $product, int $quantity, PricingContext $context): LineResult
    {
        $price = $product->price;
        $applied = [];

        foreach ($this->discounts as $rule) {
            $discount = $rule->discountFor($product, $context);

            if ($discount === null) {
                continue;
            }

            $price = $price->withDiscount($discount->percent);
            $applied[] = $discount;
        }

        $unitPrice = $price->roundToRubles();

        return new LineResult($product, $quantity, $unitPrice, $unitPrice->multiply($quantity), $applied);
    }
}
