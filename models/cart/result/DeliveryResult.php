<?php

declare(strict_types=1);

namespace app\models\cart\result;

use app\models\cart\DeliveryType;
use app\models\shared\Money;

/**
 * Рассчитанная доставка: итоговая цена (0, если бесплатно) и цена по тарифу.
 */
final readonly class DeliveryResult
{
    public function __construct(
        public DeliveryType $type,
        public Money $price,
        public Money $basePrice,
    ) {
    }

    public function isFree(): bool
    {
        return $this->price->isZero();
    }
}
