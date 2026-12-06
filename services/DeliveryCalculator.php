<?php

declare(strict_types=1);

namespace app\services;

use app\models\cart\DeliveryType;
use app\models\cart\result\DeliveryResult;
use app\models\shared\Money;
use app\repositories\SettingsRepositoryInterface;

/**
 * Стоимость доставки. Обычная доставка бесплатна, если достигнут бонусный порог;
 * экспресс-доставка всегда платная.
 */
final class DeliveryCalculator
{
    public function __construct(private readonly SettingsRepositoryInterface $settings)
    {
    }

    /**
     * @param Money $goodsTotal сумма товаров после всех скидок, без доставки
     */
    public function calculate(DeliveryType $type, Money $goodsTotal): DeliveryResult
    {
        $settings = $this->settings->get();
        $basePrice = $settings->deliveryPrice($type);
        $free = $type->canBeFree() && $settings->isBonusThresholdReached($goodsTotal);

        return new DeliveryResult($type, $free ? Money::zero() : $basePrice, $basePrice);
    }
}
