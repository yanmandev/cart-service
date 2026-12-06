<?php

declare(strict_types=1);

namespace app\models;

use app\models\cart\DeliveryType;
use app\models\shared\Money;
use app\models\shared\Percent;
use InvalidArgumentException;

/**
 * Общие правила магазина: скидка зарегистрированному покупателю, бонусный порог, цены доставки.
 */
final readonly class ShopSettings
{
    /**
     * @param Money $bonusThreshold сумма заказа, от которой покупатель получает подарок и бесплатную доставку
     * @param array<string, Money> $deliveryPrices ключ — значение DeliveryType
     */
    public function __construct(
        public Percent $registeredCustomerDiscount,
        public Money $bonusThreshold,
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

    /**
     * Достигнут ли бонусный порог: порог включается, сравнивается сумма товаров после всех скидок.
     */
    public function isBonusThresholdReached(Money $goodsTotal): bool
    {
        return $goodsTotal->greaterThanOrEqual($this->bonusThreshold);
    }
}
