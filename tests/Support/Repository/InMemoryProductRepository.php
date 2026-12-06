<?php

declare(strict_types=1);

namespace app\tests\Support\Repository;

use app\models\catalog\Product;
use app\repositories\ProductRepositoryInterface;

final class InMemoryProductRepository implements ProductRepositoryInterface
{
    /** @var array<string, Product> */
    private array $products = [];

    public function __construct(Product ...$products)
    {
        foreach ($products as $product) {
            $this->products[$product->id] = $product;
        }
    }

    public function find(string $id): ?Product
    {
        return $this->products[$id] ?? null;
    }

    public function all(): array
    {
        return $this->products;
    }
}
