<?php

declare(strict_types=1);

namespace app\models\cart\result;

use app\models\cart\DiscountType;
use app\models\shared\Percent;

/**
 * Скидка, применённая к строке корзины.
 */
final readonly class AppliedDiscount
{
    /**
     * @param string|null $source откуда скидка: id категории с акцией, код промокода; null — для скидки покупателю
     */
    public function __construct(
        public DiscountType $type,
        public Percent $percent,
        public ?string $source = null,
    ) {
    }

    /**
     * @return array{type: string, percent: int|float, source: string|null}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'percent' => $this->percent->toNumber(),
            'source' => $this->source,
        ];
    }
}
