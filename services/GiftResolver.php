<?php

declare(strict_types=1);

namespace app\services;

use app\models\catalog\Product;
use app\models\shared\Money;
use app\repositories\ProductRepositoryInterface;
use app\repositories\SettingsRepositoryInterface;
use UnexpectedValueException;

/**
 * Подарок к заказу: один товар из настроек, если достигнут бонусный порог.
 * Подарок не зависит от типа доставки — бесплатной экспресс-доставки не бывает, а подарок положен.
 */
final class GiftResolver
{
    public function __construct(
        private readonly SettingsRepositoryInterface $settings,
        private readonly ProductRepositoryInterface $products,
    ) {
    }

    /**
     * @param Money $goodsTotal сумма товаров после всех скидок, без доставки
     */
    public function resolve(Money $goodsTotal): ?Product
    {
        $settings = $this->settings->get();

        if (!$settings->isBonusThresholdReached($goodsTotal)) {
            return null;
        }

        return $this->products->find($settings->giftProductId)
            ?? throw new UnexpectedValueException(sprintf('Gift product "%s" not found.', $settings->giftProductId));
    }
}
