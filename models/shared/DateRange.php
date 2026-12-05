<?php

declare(strict_types=1);

namespace app\models\shared;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Inclusive range of calendar days. Either bound may be open (null).
 *
 * A moment is compared by its calendar date in its own timezone, so callers pass
 * shop-local time (the clock already returns Europe/Moscow).
 */
final class DateRange
{
    private const FORMAT = 'Y-m-d';

    private function __construct(
        private readonly ?string $from,
        private readonly ?string $to,
    ) {
    }

    public static function fromStrings(?string $from, ?string $to): self
    {
        $from = self::normalize($from);
        $to = self::normalize($to);

        if ($from !== null && $to !== null && $from > $to) {
            throw new InvalidArgumentException(sprintf('Date range start %s is after its end %s.', $from, $to));
        }

        return new self($from, $to);
    }

    public static function unbounded(): self
    {
        return new self(null, null);
    }

    public function contains(DateTimeInterface $moment): bool
    {
        $day = $moment->format(self::FORMAT);

        return ($this->from === null || $day >= $this->from)
            && ($this->to === null || $day <= $this->to);
    }

    public function from(): ?string
    {
        return $this->from;
    }

    public function to(): ?string
    {
        return $this->to;
    }

    private static function normalize(?string $date): ?string
    {
        if ($date === null) {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat('!' . self::FORMAT, $date);

        if ($parsed === false || $parsed->format(self::FORMAT) !== $date) {
            throw new InvalidArgumentException(sprintf('Invalid date "%s", expected format YYYY-MM-DD.', $date));
        }

        return $date;
    }
}
