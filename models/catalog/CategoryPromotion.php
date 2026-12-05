<?php

declare(strict_types=1);

namespace app\models\catalog;

use app\models\shared\DateRange;
use app\models\shared\Percent;
use DateTimeInterface;

/**
 * Percent discount on a category for a period of days.
 */
final readonly class CategoryPromotion
{
    public function __construct(
        public Percent $percent,
        public DateRange $period,
    ) {
    }

    public function isActiveOn(DateTimeInterface $moment): bool
    {
        return !$this->percent->isZero() && $this->period->contains($moment);
    }
}
