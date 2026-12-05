<?php

declare(strict_types=1);

namespace app\tests\Unit\Models\Shared;

use app\models\shared\Money;
use app\models\shared\Percent;
use Codeception\Test\Unit;
use InvalidArgumentException;

final class MoneyTest extends Unit
{
    // Сумма создаётся из целого числа и из строки с дробной частью.
    public function testCreatesFromIntAndString(): void
    {
        $this->assertSame(2990, Money::of(2990)->toRubles());
        $this->assertSame('2990.500000', Money::of('2990.5')->amount());
        $this->assertTrue(Money::zero()->isZero());
    }

    /**
     * Отрицательные, нечисловые и экспоненциальные суммы отклоняются.
     *
     * @dataProvider invalidAmounts
     */
    public function testRejectsInvalidAmount(string $amount): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::of($amount);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidAmounts(): array
    {
        return [
            'negative' => ['-1'],
            'not a number' => ['abc'],
            'exponent' => ['1e3'],
            'empty' => [''],
        ];
    }

    // Сложение, вычитание и умножение на количество.
    public function testArithmetic(): void
    {
        $money = Money::of(1000);

        $this->assertSame(1500, $money->add(Money::of(500))->toRubles());
        $this->assertSame(250, $money->subtract(Money::of(750))->toRubles());
        $this->assertSame(3000, $money->multiply(3)->toRubles());
    }

    // Вычитание, которое увело бы сумму в минус, запрещено.
    public function testSubtractCannotGoNegative(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::of(100)->subtract(Money::of(101));
    }

    // Процент от суммы и сумма со скидкой, в том числе с дробным процентом.
    public function testPercentAndDiscount(): void
    {
        $money = Money::of(2990);

        $this->assertSame('299.000000', $money->percentOf(Percent::of(10))->amount());
        $this->assertSame('2691.000000', $money->withDiscount(Percent::of(10))->amount());
        $this->assertSame('2765.750000', $money->withDiscount(Percent::of('7.5'))->amount());
    }

    // Цепочка скидок считается без потери точности, округление только в конце.
    public function testSequentialDiscountsKeepPrecision(): void
    {
        // 2990 − 10% − 5% − 10% = 2300.805 → 2301
        $price = Money::of(2990)
            ->withDiscount(Percent::of(10))
            ->withDiscount(Percent::of(5))
            ->withDiscount(Percent::of(10));

        $this->assertSame('2300.805000', $price->amount());
        $this->assertSame(2301, $price->toRubles());
    }

    /**
     * Округление до рубля: половина и больше — вверх, меньше половины — вниз.
     *
     * @dataProvider roundingCases
     */
    public function testRoundsHalfUp(string $amount, int $expected): void
    {
        $this->assertSame($expected, Money::of($amount)->toRubles());
        $this->assertSame($expected . '.000000', Money::of($amount)->roundToRubles()->amount());
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function roundingCases(): array
    {
        return [
            'exact' => ['100', 100],
            'below half' => ['99.499999', 99],
            'half' => ['99.5', 100],
            'above half' => ['99.51', 100],
            'zero' => ['0.4', 0],
        ];
    }

    // Сравнение сумм не зависит от записи (100 и 100.00 равны).
    public function testComparison(): void
    {
        $this->assertTrue(Money::of(100)->equals(Money::of('100.00')));
        $this->assertTrue(Money::of(99)->lessThan(Money::of(100)));
        $this->assertTrue(Money::of(100)->greaterThanOrEqual(Money::of(100)));
        $this->assertFalse(Money::of(99)->greaterThanOrEqual(Money::of(100)));
    }
}
