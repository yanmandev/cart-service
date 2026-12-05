<?php

declare(strict_types=1);

namespace app\repositories\json;

use app\models\catalog\Category;
use app\models\catalog\CategoryPromotion;
use app\models\shared\DateRange;
use app\models\shared\Percent;
use app\repositories\CategoryRepositoryInterface;
use InvalidArgumentException;

/**
 * @extends AbstractJsonRepository<Category>
 */
final class JsonCategoryRepository extends AbstractJsonRepository implements CategoryRepositoryInterface
{
    public function find(string $id): ?Category
    {
        return $this->items()[$id] ?? null;
    }

    public function all(): array
    {
        return $this->items();
    }

    protected function fileName(): string
    {
        return 'categories.json';
    }

    protected function hydrate(array $row): Category
    {
        $promotion = $row['promotion'] ?? null;

        return new Category(
            id: self::required($row, 'id'),
            name: self::required($row, 'name'),
            parentId: $row['parentId'] ?? null,
            hidden: (bool) ($row['hidden'] ?? false),
            promotion: is_array($promotion)
                ? new CategoryPromotion(
                    Percent::of(self::required($promotion, 'percent')),
                    DateRange::fromStrings($promotion['from'] ?? null, $promotion['to'] ?? null),
                )
                : null,
        );
    }

    protected function keyOf(object $item): string
    {
        return $item->id;
    }

    protected function validateAll(array $items): void
    {
        foreach ($items as $category) {
            if ($category->parentId !== null && !isset($items[$category->parentId])) {
                throw new InvalidArgumentException(sprintf(
                    'Category "%s" refers to unknown parent "%s".',
                    $category->id,
                    $category->parentId,
                ));
            }
        }
    }
}
