<?php

declare(strict_types=1);

namespace app\components\clock;

use DateTimeImmutable;

/**
 * Source of the current time. Always returns shop-local time (Europe/Moscow).
 */
interface ClockInterface
{
    public function now(): DateTimeImmutable;
}
