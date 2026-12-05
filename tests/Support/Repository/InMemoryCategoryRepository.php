<?php

declare(strict_types=1);

namespace app\tests\Support\Repository;

use app\models\catalog\Category;
use app\repositories\CategoryRepositoryInterface;

final class InMemoryCategoryRepository implements CategoryRepositoryInterface
{
    /** @var array<string, Category> */
    private array $categories = [];

    public function __construct(Category ...$categories)
    {
        foreach ($categories as $category) {
            $this->categories[$category->id] = $category;
        }
    }

    public function find(string $id): ?Category
    {
        return $this->categories[$id] ?? null;
    }

    public function all(): array
    {
        return $this->categories;
    }
}
