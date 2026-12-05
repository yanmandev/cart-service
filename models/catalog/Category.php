<?php

declare(strict_types=1);

namespace app\models\catalog;

use DateTimeInterface;

final readonly class Category
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $parentId = null,
        public bool $hidden = false,
        public ?CategoryPromotion $promotion = null,
    ) {
    }

    /**
     * The category's own promotion if it works on the given moment.
     * A hidden category never gives its promotion.
     */
    public function activePromotionOn(DateTimeInterface $moment): ?CategoryPromotion
    {
        if ($this->hidden || $this->promotion === null || !$this->promotion->isActiveOn($moment)) {
            return null;
        }

        return $this->promotion;
    }

    public function isRoot(): bool
    {
        return $this->parentId === null;
    }
}
