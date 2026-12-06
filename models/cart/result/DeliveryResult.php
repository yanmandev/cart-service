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

    /**
     * @return array{type: string, price: int, basePrice: int, free: bool}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'price' => $this->price->toRubles(),
            'basePrice' => $this->basePrice->toRubles(),
            'free' => $this->isFree(),
        ];
    }
}
