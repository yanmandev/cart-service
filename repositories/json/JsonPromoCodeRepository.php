<?php

declare(strict_types=1);

namespace app\repositories\json;

use app\models\promo\PromoCode;
use app\models\shared\DateRange;
use app\models\shared\Money;
use app\models\shared\Percent;
use app\repositories\PromoCodeRepositoryInterface;

/**
 * @extends AbstractJsonRepository<PromoCode>
 */
final class JsonPromoCodeRepository extends AbstractJsonRepository implements PromoCodeRepositoryInterface
{
    public function findByCode(string $code): ?PromoCode
    {
        return $this->items()[PromoCode::normalizeCode($code)] ?? null;
    }

    protected function fileName(): string
    {
        return 'promo_codes.json';
    }

    protected function hydrate(array $row): PromoCode
    {
        $minOrderAmount = $row['minOrderAmount'] ?? null;

        return new PromoCode(
            code: PromoCode::normalizeCode(self::required($row, 'code')),
            percent: Percent::of(self::required($row, 'percent')),
            validity: DateRange::fromStrings($row['validFrom'] ?? null, $row['validTo'] ?? null),
            minOrderAmount: $minOrderAmount === null ? null : Money::of($minOrderAmount),
        );
    }

    protected function keyOf(object $item): string
    {
        return $item->code;
    }
}
