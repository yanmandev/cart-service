<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\catalog\Product;

interface ProductRepositoryInterface
{
    public function find(string $id): ?Product;

    /**
     * @return array<string, Product> keyed by id
     */
    public function all(): array;
}
