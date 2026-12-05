<?php

declare(strict_types=1);

namespace app\models\catalog;

/**
 * Seller of products. Each legal entity receives its own payment for an order.
 */
final readonly class LegalEntity
{
    public function __construct(
        public string $id,
        public string $name,
        public string $inn,
        public bool $deliveryOperator = false,
    ) {
    }
}
