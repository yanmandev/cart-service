<?php

declare(strict_types=1);

namespace app\components\clock;

use DateTimeImmutable;

/**
 * Clock frozen at a given moment: for tests and reproducible calculations.
 */
final class FixedClock implements ClockInterface
{
    public function __construct(private readonly DateTimeImmutable $now)
    {
    }

    public static function at(string $datetime, string $timezone = 'Europe/Moscow'): self
    {
        return new self(new DateTimeImmutable($datetime, new \DateTimeZone($timezone)));
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
