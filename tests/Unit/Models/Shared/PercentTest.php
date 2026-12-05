<?php

declare(strict_types=1);

namespace app\tests\Unit\Models\Shared;

use app\models\shared\Percent;
use Codeception\Test\Unit;
use InvalidArgumentException;

final class PercentTest extends Unit
{
    // Допустимые проценты, включая дробные и границы 0 и 100.
    public function testCreatesValidPercent(): void
    {
        $this->assertSame(10, Percent::of(10)->toNumber());
        $this->assertSame(7.5, Percent::of('7.5')->toNumber());
        $this->assertSame(0, Percent::of(0)->toNumber());
        $this->assertTrue(Percent::of(0)->isZero());
        $this->assertSame(100, Percent::of(100)->toNumber());
    }

    /**
     * Отрицательные, больше 100 и нечисловые проценты отклоняются.
     *
     * @dataProvider invalidValues
     */
    public function testRejectsInvalidValue(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Percent::of($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValues(): array
    {
        return [
            'negative' => ['-5'],
            'over 100' => ['100.01'],
            'not a number' => ['ten'],
        ];
    }

    // Сравнение процентов не зависит от записи (10 и 10.0 равны).
    public function testComparison(): void
    {
        $this->assertTrue(Percent::of(15)->greaterThan(Percent::of(10)));
        $this->assertFalse(Percent::of(10)->greaterThan(Percent::of('10.0')));
        $this->assertSame(0, Percent::of(10)->compare(Percent::of('10.00')));
    }
}
