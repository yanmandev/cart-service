<?php

declare(strict_types=1);

namespace app\services\pricing;

use app\models\cart\DiscountType;
use app\models\cart\result\AppliedDiscount;
use app\models\catalog\Product;
use app\repositories\SettingsRepositoryInterface;

/**
 * Скидка зарегистрированному покупателю (процент — из настроек магазина).
 */
final class RegisteredCustomerDiscount implements DiscountInterface
{
    public function __construct(private readonly SettingsRepositoryInterface $settings)
    {
    }

    public function discountFor(Product $product, PricingContext $context): ?AppliedDiscount
    {
        $percent = $this->settings->get()->registeredCustomerDiscount;

        if (!$context->registeredCustomer || $percent->isZero()) {
            return null;
        }

        return new AppliedDiscount(DiscountType::RegisteredCustomer, $percent);
    }
}
