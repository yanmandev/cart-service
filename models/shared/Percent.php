<?php

declare(strict_types=1);

namespace app\models\shared;

use InvalidArgumentException;

/**
 * Percent value in the range 0..100, may be fractional (e.g. 7.5).
 */
final class Percent
{
    private const SCALE = 4;
    private const NUMBER_PATTERN = '/^\d+(\.\d+)?$/';

    private function __construct(private readonly string $value)
    {
    }

    public static function of(int|string $value): self
    {
        $value = (string) $value;

        if (!preg_match(self::NUMBER_PATTERN, $value) || bccomp($value, '100', self::SCALE) > 0) {
            throw new InvalidArgumentException(sprintf('Percent must be a number from 0 to 100, "%s" given.', $value));
        }

        return new self(bcadd($value, '0', self::SCALE));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function compare(self $other): int
    {
        return bccomp($this->value, $other->value, self::SCALE);
    }

    public function greaterThan(self $other): bool
    {
        return $this->compare($other) > 0;
    }

    public function isZero(): bool
    {
        return bccomp($this->value, '0', self::SCALE) === 0;
    }

    /**
     * Number for API output: 10 instead of "10.0000", 7.5 instead of "7.5000".
     */
    public function toNumber(): int|float
    {
        $trimmed = rtrim(rtrim($this->value, '0'), '.');

        return str_contains($trimmed, '.') ? (float) $trimmed : (int) $trimmed;
    }
}
