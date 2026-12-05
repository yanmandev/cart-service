<?php

declare(strict_types=1);

namespace app\repositories\json;

use app\models\catalog\Product;
use app\models\shared\Money;
use app\repositories\ProductRepositoryInterface;

/**
 * @extends AbstractJsonRepository<Product>
 */
final class JsonProductRepository extends AbstractJsonRepository implements ProductRepositoryInterface
{
    public function find(string $id): ?Product
    {
        return $this->items()[$id] ?? null;
    }

    public function all(): array
    {
        return $this->items();
    }

    protected function fileName(): string
    {
        return 'products.json';
    }

    protected function hydrate(array $row): Product
    {
        return new Product(
            id: self::required($row, 'id'),
            name: self::required($row, 'name'),
            price: Money::of(self::required($row, 'price')),
            legalEntityId: self::required($row, 'legalEntityId'),
            categoryIds: array_values($row['categoryIds'] ?? []),
        );
    }

    protected function keyOf(object $item): string
    {
        return $item->id;
    }
}
