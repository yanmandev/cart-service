<?php

declare(strict_types=1);

namespace app\models\shared;

use InvalidArgumentException;

/**
 * Неотрицательная денежная сумма в рублях.
 *
 * Арифметика на bcmath с повышенной внутренней точностью, поэтому цепочка процентных
 * скидок не накапливает ошибок float. Округление до целых рублей — только по явному
 * запросу (roundToRubles / toRubles).
 */
final class Money
{
    private const SCALE = 6;
    private const NUMBER_PATTERN = '/^\d+(\.\d+)?$/';

    private function __construct(private readonly string $amount)
    {
    }

    public static function zero(): self
    {
        return self::of(0);
    }

    public static function of(int|string $amount): self
    {
        $amount = (string) $amount;

        if (!preg_match(self::NUMBER_PATTERN, $amount)) {
            throw new InvalidArgumentException(sprintf('Invalid money amount "%s".', $amount));
        }

        return new self(bcadd($amount, '0', self::SCALE));
    }

    public function add(self $other): self
    {
        return new self(bcadd($this->amount, $other->amount, self::SCALE));
    }

    public function subtract(self $other): self
    {
        if ($this->lessThan($other)) {
            throw new InvalidArgumentException('Money amount cannot become negative.');
        }

        return new self(bcsub($this->amount, $other->amount, self::SCALE));
    }

    public function multiply(int $multiplier): self
    {
        if ($multiplier < 0) {
            throw new InvalidArgumentException('Multiplier cannot be negative.');
        }

        return new self(bcmul($this->amount, (string) $multiplier, self::SCALE));
    }

    /**
     * Указанный процент от суммы: 1000 × 15% = 150.
     */
    public function percentOf(Percent $percent): self
    {
        return new self(bcdiv(bcmul($this->amount, $percent->value(), self::SCALE), '100', self::SCALE));
    }

    /**
     * Сумма, уменьшенная на указанный процент: 1000 − 15% = 850.
     */
    public function withDiscount(Percent $percent): self
    {
        return $this->subtract($this->percentOf($percent));
    }

    /**
     * Округление до целых рублей, половина вверх: 99.5 → 100, 99.49 → 99.
     */
    public function roundToRubles(): self
    {
        // bcadd отбрасывает дробную часть к нулю, сумма никогда не отрицательная.
        return new self(bcadd(bcadd($this->amount, '0.5', 0), '0', self::SCALE));
    }

    public function toRubles(): int
    {
        return (int) bcadd($this->roundToRubles()->amount, '0', 0);
    }

    public function compare(self $other): int
    {
        return bccomp($this->amount, $other->amount, self::SCALE);
    }

    public function equals(self $other): bool
    {
        return $this->compare($other) === 0;
    }

    public function lessThan(self $other): bool
    {
        return $this->compare($other) < 0;
    }

    public function greaterThanOrEqual(self $other): bool
    {
        return $this->compare($other) >= 0;
    }

    public function isZero(): bool
    {
        return $this->equals(self::zero());
    }

    /**
     * Точное десятичное представление, например "2691.000000".
     */
    public function amount(): string
    {
        return $this->amount;
    }
}
