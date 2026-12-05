<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\catalog\Category;

interface CategoryRepositoryInterface
{
    public function find(string $id): ?Category;

    /**
     * @return array<string, Category> keyed by id
     */
    public function all(): array;
}
