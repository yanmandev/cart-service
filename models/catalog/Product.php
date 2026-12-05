<?php

declare(strict_types=1);

namespace app\models\catalog;

use app\models\shared\Money;

final readonly class Product
{
    /**
     * @param list<string> $categoryIds
     */
    public function __construct(
        public string $id,
        public string $name,
        public Money $price,
        public string $legalEntityId,
        public array $categoryIds = [],
    ) {
    }
}
