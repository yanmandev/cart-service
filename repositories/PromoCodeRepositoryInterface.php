<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\promo\PromoCode;

interface PromoCodeRepositoryInterface
{
    /**
     * Поиск без учёта регистра.
     */
    public function findByCode(string $code): ?PromoCode;
}
