<?php

declare(strict_types=1);

namespace app\tests\Unit\Services\Pricing;

use app\components\clock\FixedClock;
use app\models\promo\PromoCode;
use app\models\promo\PromoCodeRejection;
use app\models\shared\DateRange;
use app\models\shared\Money;
use app\models\shared\Percent;
use app\services\pricing\PromoCodeValidator;
use app\tests\Support\Repository\InMemoryPromoCodeRepository;
use Codeception\Test\Unit;
use LogicException;

final class PromoCodeValidatorTest extends Unit
{
    private PromoCodeValidator $validator;

    protected function _before(): void
    {
        $this->validator = new PromoCodeValidator(new InMemoryPromoCodeRepository(
            new PromoCode('WELCOME5', Percent::of(5), DateRange::unbounded()),
            new PromoCode(
                'WINTER10',
                Percent::of(10),
                DateRange::fromStrings('2026-12-01', '2027-02-28'),
                Money::of(5000),
            ),
        ));
    }

    /**
     * Причина отказа зависит от того, какая проверка не пройдена первой.
     *
     * @dataProvider rejectionProvider
     */
    public function testRejection(string $code, string $moment, int $amount, PromoCodeRejection $expected): void
    {
        $check = $this->validator->check($code, FixedClock::at($moment)->now(), Money::of($amount));

        $this->assertFalse($check->isApplied());
        $this->assertSame($expected, $check->rejection);
    }

    public static function rejectionProvider(): array
    {
        return [
            'неизвестный код' => ['NOPE', '2026-12-05', 10000, PromoCodeRejection::NotFound],
            'ещё не начал действовать' => ['WINTER10', '2026-11-30 23:59', 10000, PromoCodeRejection::NotActive],
            'срок истёк раньше суммы' => ['WINTER10', '2027-03-01', 100, PromoCodeRejection::NotActive],
            'мала сумма' => ['WINTER10', '2026-12-05', 4999, PromoCodeRejection::MinOrderAmountNotReached],
        ];
    }

    // Сумма, ровно равная минимальной, подходит; код ищется без учёта регистра и пробелов.
    public function testAppliedAtExactMinAmountIgnoringCase(): void
    {
        $check = $this->validator->check('  winter10 ', FixedClock::at('2026-12-05')->now(), Money::of(5000));

        $this->assertTrue($check->isApplied());
        $this->assertNull($check->rejection);
        $this->assertSame('WINTER10', $check->promoCode()->code);
    }

    // В отказе код нормализован, а запросить сам промокод нельзя.
    public function testRejectedCheckHasNormalizedCodeAndNoPromo(): void
    {
        $check = $this->validator->check(' nope ', FixedClock::at('2026-12-05')->now(), Money::of(1000));

        $this->assertSame('NOPE', $check->code);
        $this->expectException(LogicException::class);

        $check->promoCode();
    }
}
