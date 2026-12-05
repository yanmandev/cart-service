<?php

declare(strict_types=1);

namespace app\components\clock;

use DateTimeImmutable;

/**
 * Источник текущего времени. Всегда возвращает время магазина (Europe/Moscow).
 */
interface ClockInterface
{
    public function now(): DateTimeImmutable;
}
