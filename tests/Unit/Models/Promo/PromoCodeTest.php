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
    public function testValidity(): void
    {
        $code = new PromoCode('WINTER10', Percent::of(10), DateRange::fromStrings('2026-12-01', '2027-02-28'));

        $this->assertTrue($code->isValidOn(FixedClock::at('2027-02-28 23:59:59')->now()));
        $this->assertFalse($code->isValidOn(FixedClock::at('2026-11-30 23:59:59')->now()));
    }

    public function testMinOrderAmount(): void
    {
        $code = new PromoCode('WINTER10', Percent::of(10), DateRange::unbounded(), Money::of(5000));

        $this->assertTrue($code->meetsMinOrderAmount(Money::of(5000)));
        $this->assertFalse($code->meetsMinOrderAmount(Money::of('4999.99')));
    }

    public function testNoMinOrderAmount(): void
    {
        $code = new PromoCode('WELCOME5', Percent::of(5), DateRange::unbounded());

        $this->assertTrue($code->meetsMinOrderAmount(Money::zero()));
    }

    public function testNormalizesCode(): void
    {
        $this->assertSame('WINTER10', PromoCode::normalizeCode('  winter10 '));
    }
}
