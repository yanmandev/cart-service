<?php

declare(strict_types=1);

namespace app\models;

use app\models\cart\DeliveryType;
use app\models\shared\Money;
use app\models\shared\Percent;
use InvalidArgumentException;

/**
 * Shop-wide pricing rules: registered customer discount, gift threshold, delivery prices.
 */
final readonly class ShopSettings
{
    /**
     * @param array<string, Money> $deliveryPrices keyed by DeliveryType value
     */
    public function __construct(
        public Percent $registeredCustomerDiscount,
        public Money $giftThreshold,
        public string $giftProductId,
        private array $deliveryPrices,
    ) {
        foreach (DeliveryType::cases() as $type) {
            if (!isset($deliveryPrices[$type->value]) || !$deliveryPrices[$type->value] instanceof Money) {
                throw new InvalidArgumentException(sprintf('Delivery price for "%s" is not set.', $type->value));
            }
        }
    }

    public function deliveryPrice(DeliveryType $type): Money
    {
        return $this->deliveryPrices[$type->value];
    }
}
