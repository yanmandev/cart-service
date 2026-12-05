<?php

declare(strict_types=1);

namespace app\services;

use app\models\catalog\Category;
use app\models\catalog\CategoryPromotion;
use app\repositories\CategoryRepositoryInterface;
use DateTimeInterface;
use UnexpectedValueException;

/**
 * Навигация по дереву категорий.
 */
final class CategoryTree
{
    public function __construct(private readonly CategoryRepositoryInterface $categories)
    {
    }

    /**
     * Категория и все её предки, начиная с самой категории.
     *
     * @return list<Category>
     */
    public function lineage(string $categoryId): array
    {
        $lineage = [];
        $visited = [];
        $currentId = $categoryId;

        while ($currentId !== null) {
            if (isset($visited[$currentId])) {
                throw new UnexpectedValueException(sprintf('Category cycle detected at "%s".', $currentId));
            }

            $category = $this->categories->find($currentId)
                ?? throw new UnexpectedValueException(sprintf('Unknown category "%s".', $currentId));

            $visited[$currentId] = true;
            $lineage[] = $category;
            $currentId = $category->parentId;
        }

        return $lineage;
    }

    /**
     * Акции, действующие в указанный момент для товаров из указанных категорий:
     * собственные акции категорий плюс унаследованные от предков.
     * Скрытые категории акцию не дают, но и не блокируют акции своих предков.
     *
     * @param list<string> $categoryIds
     *
     * @return array<string, CategoryPromotion> ключ — id категории, которой принадлежит акция
     */
    public function activePromotions(array $categoryIds, DateTimeInterface $moment): array
    {
        $promotions = [];

        foreach ($categoryIds as $categoryId) {
            foreach ($this->lineage($categoryId) as $category) {
                $promotion = $category->activePromotionOn($moment);

                if ($promotion !== null) {
                    $promotions[$category->id] = $promotion;
                }
            }
        }

        return $promotions;
    }
}
