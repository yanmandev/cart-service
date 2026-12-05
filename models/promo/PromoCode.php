<?php

declare(strict_types=1);

namespace app\models\promo;

use app\models\shared\DateRange;
use app\models\shared\Money;
use app\models\shared\Percent;
use DateTimeInterface;

final readonly class PromoCode
{
    public function __construct(
        public string $code,
        public Percent $percent,
        public DateRange $validity,
        public ?Money $minOrderAmount = null,
    ) {
    }

    public function isValidOn(DateTimeInterface $moment): bool
    {
        return $this->validity->contains($moment);
    }

    public function meetsMinOrderAmount(Money $orderAmount): bool
    {
        return $this->minOrderAmount === null || $orderAmount->greaterThanOrEqual($this->minOrderAmount);
    }

    /**
     * Codes are matched case-insensitively and without surrounding spaces.
     */
    public static function normalizeCode(string $code): string
    {
        return mb_strtoupper(trim($code));
    }
}
