<?php

declare(strict_types=1);

namespace app\models\catalog;

/**
 * Продавец товаров. Каждое юрлицо получает по заказу отдельный платёж.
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
