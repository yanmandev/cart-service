<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\promo\PromoCode;

interface PromoCodeRepositoryInterface
{
    /**
     * Case-insensitive lookup.
     */
    public function findByCode(string $code): ?PromoCode;
}
