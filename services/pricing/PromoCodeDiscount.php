<?php

declare(strict_types=1);

namespace app\services\pricing;

use app\models\cart\DiscountType;
use app\models\cart\result\AppliedDiscount;
use app\models\catalog\Product;

/**
 * Скидка по промокоду. Срок и минимальную сумму здесь не проверяем: в контекст попадает
 * только промокод, который уже прошёл PromoCodeValidator.
 */
final class PromoCodeDiscount implements DiscountInterface
{
    public function discountFor(Product $product, PricingContext $context): ?AppliedDiscount
    {
        $promoCode = $context->promoCode;

        if ($promoCode === null || $promoCode->percent->isZero()) {
            return null;
        }

        return new AppliedDiscount(DiscountType::PromoCode, $promoCode->percent, $promoCode->code);
    }
}
