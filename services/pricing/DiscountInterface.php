<?php

declare(strict_types=1);

namespace app\services\pricing;

use app\models\cart\result\AppliedDiscount;
use app\models\catalog\Product;

/**
 * Правило скидки на товар (стратегия). Новый вид скидки — новая реализация, калькулятор не меняется.
 */
interface DiscountInterface
{
    /**
     * Скидка на товар в данных условиях или null, если правило к товару не применяется.
     */
    public function discountFor(Product $product, PricingContext $context): ?AppliedDiscount;
}
