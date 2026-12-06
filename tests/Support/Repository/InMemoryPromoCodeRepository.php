<?php

declare(strict_types=1);

namespace app\tests\Support\Repository;

use app\models\promo\PromoCode;
use app\repositories\PromoCodeRepositoryInterface;

final class InMemoryPromoCodeRepository implements PromoCodeRepositoryInterface
{
    /** @var array<string, PromoCode> */
    private array $promoCodes = [];

    public function __construct(PromoCode ...$promoCodes)
    {
        foreach ($promoCodes as $promoCode) {
            $this->promoCodes[PromoCode::normalizeCode($promoCode->code)] = $promoCode;
        }
    }

    public function findByCode(string $code): ?PromoCode
    {
        return $this->promoCodes[PromoCode::normalizeCode($code)] ?? null;
    }
}
