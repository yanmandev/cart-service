<?php

declare(strict_types=1);

namespace app\tests\Support\Repository;

use app\models\shared\Money;
use app\models\shared\Percent;
use app\models\ShopSettings;
use app\repositories\SettingsRepositoryInterface;

final class InMemorySettingsRepository implements SettingsRepositoryInterface
{
    public function __construct(private readonly ShopSettings $settings)
    {
    }

    /**
     * Настройки как в data/settings.json; скидку покупателю и порог можно переопределить.
     */
    public static function defaults(int $customerDiscountPercent = 5, int $bonusThreshold = 7000): self
    {
        return new self(new ShopSettings(
            registeredCustomerDiscount: Percent::of($customerDiscountPercent),
            bonusThreshold: Money::of($bonusThreshold),
            giftProductId: 'shaker',
            deliveryPrices: ['standard' => Money::of(390), 'express' => Money::of(790)],
        ));
    }

    public function get(): ShopSettings
    {
        return $this->settings;
    }
}
