<?php

declare(strict_types=1);

namespace app\models\promo;

use LogicException;

/**
 * Результат проверки введённого промокода: либо найденный и применимый промокод, либо причина отказа.
 */
final readonly class PromoCodeCheck
{
    private function __construct(
        public string $code,
        public ?PromoCode $promoCode,
        public ?PromoCodeRejection $rejection,
    ) {
    }

    public static function applied(PromoCode $promoCode): self
    {
        return new self($promoCode->code, $promoCode, null);
    }

    public static function rejected(string $code, PromoCodeRejection $rejection): self
    {
        return new self(PromoCode::normalizeCode($code), null, $rejection);
    }

    public function isApplied(): bool
    {
        return $this->promoCode !== null;
    }

    public function promoCode(): PromoCode
    {
        return $this->promoCode ?? throw new LogicException(sprintf('Promo code "%s" is not applied.', $this->code));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'applied' => $this->isApplied(),
            'percent' => $this->promoCode?->percent->toNumber(),
            'rejection' => $this->rejection === null ? null : [
                'reason' => $this->rejection->value,
                'message' => $this->rejection->message(),
            ],
        ];
    }
}
