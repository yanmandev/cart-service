<?php

declare(strict_types=1);

namespace app\services\pricing;

use app\models\promo\PromoCode;
use DateTimeImmutable;

/**
 * Условия расчёта цен: момент расчёта, статус покупателя и уже проверенный промокод.
 */
final readonly class PricingContext
{
    /**
     * @param PromoCode|null $promoCode промокод, который прошёл проверку (PromoCodeValidator) и должен применяться
     */
    public function __construct(
        public DateTimeImmutable $moment,
        public bool $registeredCustomer = false,
        public ?PromoCode $promoCode = null,
    ) {
    }

    public function withPromoCode(PromoCode $promoCode): self
    {
        return new self($this->moment, $this->registeredCustomer, $promoCode);
    }
}
