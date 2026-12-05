<?php

declare(strict_types=1);

namespace app\services;

use app\models\catalog\Category;
use app\models\catalog\CategoryPromotion;
use app\repositories\CategoryRepositoryInterface;
use DateTimeInterface;
use UnexpectedValueException;

/**
 * Navigation over the category hierarchy.
 */
final class CategoryTree
{
    public function __construct(private readonly CategoryRepositoryInterface $categories)
    {
    }

    /**
     * The category and all its ancestors, starting from the category itself.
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
     * Promotions that work on the given moment for products in the given categories:
     * the categories' own promotions plus those inherited from ancestors.
     * Hidden categories give no promotion, but do not block their ancestors' promotions.
     *
     * @param list<string> $categoryIds
     *
     * @return array<string, CategoryPromotion> keyed by id of the category that owns the promotion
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
