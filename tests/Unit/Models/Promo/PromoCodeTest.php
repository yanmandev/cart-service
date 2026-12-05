<?php

declare(strict_types=1);

namespace app\tests\Unit\Models\Promo;

use app\components\clock\FixedClock;
use app\models\promo\PromoCode;
use app\models\shared\DateRange;
use app\models\shared\Money;
use app\models\shared\Percent;
use Codeception\Test\Unit;

final class PromoCodeTest extends Unit
{
    // Промокод действует включительно в границах своего срока.
    public function testValidity(): void
    {
        $code = new PromoCode('WINTER10', Percent::of(10), DateRange::fromStrings('2026-12-01', '2027-02-28'));

        $this->assertTrue($code->isValidOn(FixedClock::at('2027-02-28 23:59:59')->now()));
        $this->assertFalse($code->isValidOn(FixedClock::at('2026-11-30 23:59:59')->now()));
    }

    // Минимальная сумма заказа: ровно порог проходит, на копейку меньше — нет.
    public function testMinOrderAmount(): void
    {
        $code = new PromoCode('WINTER10', Percent::of(10), DateRange::unbounded(), Money::of(5000));

        $this->assertTrue($code->meetsMinOrderAmount(Money::of(5000)));
        $this->assertFalse($code->meetsMinOrderAmount(Money::of('4999.99')));
    }

    // Промокод без минимальной суммы подходит к любому заказу.
    public function testNoMinOrderAmount(): void
    {
        $code = new PromoCode('WELCOME5', Percent::of(5), DateRange::unbounded());

        $this->assertTrue($code->meetsMinOrderAmount(Money::zero()));
    }

    // Код приводится к верхнему регистру, пробелы по краям убираются.
    public function testNormalizesCode(): void
    {
        $this->assertSame('WINTER10', PromoCode::normalizeCode('  winter10 '));
    }
}
