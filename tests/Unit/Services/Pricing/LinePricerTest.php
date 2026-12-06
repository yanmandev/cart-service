<?php

declare(strict_types=1);

namespace app\tests\Unit\Services\Pricing;

use app\components\clock\FixedClock;
use app\models\cart\DiscountType;
use app\models\cart\result\AppliedDiscount;
use app\models\catalog\Product;
use app\models\shared\Money;
use app\models\shared\Percent;
use app\services\pricing\DiscountInterface;
use app\services\pricing\LinePricer;
use app\services\pricing\PricingContext;
use Codeception\Test\Unit;

final class LinePricerTest extends Unit
{
    private PricingContext $context;

    protected function _before(): void
    {
        $this->context = new PricingContext(FixedClock::at('2026-12-05 12:00')->now());
    }

    // Без скидок цена за единицу равна базовой, сумма строки — цена × количество.
    public function testWithoutDiscountsUsesBasePrice(): void
    {
        $line = (new LinePricer())->price($this->product(2990), 3, $this->context);

        $this->assertSame(2990, $line->unitPrice->toRubles());
        $this->assertSame(8970, $line->total->toRubles());
        $this->assertSame([], $line->discounts);
    }

    // Скидки применяются по очереди, каждая к уже сниженной цене: 2990 → 2691 → 2556.45 → 2300.805 → 2301.
    public function testDiscountsAreAppliedSequentially(): void
    {
        $pricer = new LinePricer(
            $this->fixed(DiscountType::CategoryPromotion, 10),
            $this->fixed(DiscountType::RegisteredCustomer, 5),
            $this->fixed(DiscountType::PromoCode, 10),
        );

        $line = $pricer->price($this->product(2990), 2, $this->context);

        $this->assertSame(2301, $line->unitPrice->toRubles());
        $this->assertSame(4602, $line->total->toRubles());
        $this->assertSame(
            [DiscountType::CategoryPromotion, DiscountType::RegisteredCustomer, DiscountType::PromoCode],
            array_map(static fn (AppliedDiscount $d): DiscountType => $d->type, $line->discounts),
        );
    }

    // Округляется цена за единицу (половина — вверх), а не сумма строки: 999 × 50% = 499.5 → 500, × 3 = 1500.
    public function testUnitPriceIsRoundedHalfUpBeforeMultiplying(): void
    {
        $pricer = new LinePricer($this->fixed(DiscountType::PromoCode, 50));

        $line = $pricer->price($this->product(999), 3, $this->context);

        $this->assertSame(500, $line->unitPrice->toRubles());
        $this->assertSame(1500, $line->total->toRubles());
    }

    // Правило, которое к товару не применяется, пропускается и не попадает в список скидок.
    public function testNotApplicableDiscountIsSkipped(): void
    {
        $none = new class implements DiscountInterface {
            public function discountFor(Product $product, PricingContext $context): ?AppliedDiscount
            {
                return null;
            }
        };

        $line = (new LinePricer($none, $this->fixed(DiscountType::RegisteredCustomer, 5)))
            ->price($this->product(1000), 1, $this->context);

        $this->assertSame(950, $line->unitPrice->toRubles());
        $this->assertCount(1, $line->discounts);
    }

    private function product(int $price): Product
    {
        return new Product('item', 'Товар', Money::of($price), 'nutrition');
    }

    private function fixed(DiscountType $type, int $percent): DiscountInterface
    {
        return new class (new AppliedDiscount($type, Percent::of($percent))) implements DiscountInterface {
            public function __construct(private readonly AppliedDiscount $discount)
            {
            }

            public function discountFor(Product $product, PricingContext $context): ?AppliedDiscount
            {
                return $this->discount;
            }
        };
    }
}
