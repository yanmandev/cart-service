<?php

declare(strict_types=1);

namespace app\models\cart\result;

use app\models\catalog\LegalEntity;
use app\models\shared\Money;

/**
 * Платёж одному юрлицу: его товары и, если юрлицо — оператор доставки, доставка.
 */
final readonly class PaymentResult
{
    public Money $total;

    public function __construct(
        public LegalEntity $legalEntity,
        public Money $goods,
        public Money $delivery,
    ) {
        $this->total = $goods->add($delivery);
    }
}
