<?php

declare(strict_types=1);

namespace app\tests\Unit\Services;

use app\components\clock\FixedClock;
use app\models\cart\Cart;
use app\models\cart\CartItem;
use app\models\cart\DeliveryType;
use app\models\cart\DiscountType;
use app\models\cart\InvalidCartException;
use app\models\cart\result\AppliedDiscount;
use app\models\cart\result\CartResult;
use app\models\catalog\Category;
use app\models\catalog\CategoryPromotion;
use app\models\catalog\LegalEntity;
use app\models\catalog\Product;
use app\models\promo\PromoCode;
use app\models\promo\PromoCodeRejection;
use app\models\shared\DateRange;
use app\models\shared\Money;
use app\models\shared\Percent;
use app\services\CartCalculator;
use app\services\CategoryTree;
use app\services\DeliveryCalculator;
use app\services\GiftResolver;
use app\services\PaymentSplitter;
use app\services\pricing\CategoryPromotionDiscount;
use app\services\pricing\LinePricer;
use app\services\pricing\PromoCodeDiscount;
use app\services\pricing\PromoCodeValidator;
use app\services\pricing\RegisteredCustomerDiscount;
use app\tests\Support\Repository\InMemoryCategoryRepository;
use app\tests\Support\Repository\InMemoryLegalEntityRepository;
use app\tests\Support\Repository\InMemoryProductRepository;
use app\tests\Support\Repository\InMemoryPromoCodeRepository;
use app\tests\Support\Repository\InMemorySettingsRepository;
use Codeception\Test\Unit;

/**
 * Расчёт корзины целиком на настоящих сервисах и данных в памяти.
 *
 * Скидка покупателю 5%, бонусный порог 7000, подарок — shaker, доставка 390 / 790.
 * Категория protein — 10% в декабре 2026. Промокод WINTER10 — 10% с 2026-12-01 по 2027-02-28 от 5000.
 * Юрлица: nutrition (оператор доставки) и merch.
 */
final class CartCalculatorTest extends Unit
{
    // Полный расчёт: скидки по очереди, подарок и бесплатная доставка от порога, платежи по юрлицам.
    public function testFullCalculation(): void
    {
        $result = $this->calculate(
            new Cart(
                [new CartItem('whey', 2), new CartItem('hoodie', 1)],
                DeliveryType::Standard,
                registeredCustomer: true,
                promoCode: 'winter10',
            ),
        );

        $this->assertSame(
            [
                'whey' => [2, 2301, 4602],
                'hoodie' => [1, 3411, 3411],
                'shaker' => [1, 0, 0],
            ],
            $this->lines($result),
        );
        $this->assertSame(
            [DiscountType::CategoryPromotion, DiscountType::RegisteredCustomer, DiscountType::PromoCode],
            array_map(static fn (AppliedDiscount $d): DiscountType => $d->type, $result->lines[0]->discounts),
        );
        $this->assertTrue($result->lines[2]->gift);
        $this->assertTrue($result->promoCode?->isApplied());
        $this->assertSame(
            ['subtotal' => 9970, 'discount' => 1957, 'goods' => 8013, 'delivery' => 0, 'total' => 8013],
            $result->toArray()['totals'],
        );
        $this->assertSame(['nutrition' => 4602, 'merch' => 3411], $this->payments($result));
    }

    // Минимальная сумма промокода сравнивается с суммой до промокода: 5000 проходит, хотя после скидки станет 4500.
    public function testPromoMinAmountIsCheckedBeforePromoDiscount(): void
    {
        $result = $this->calculate(new Cart([new CartItem('dumbbells', 1)], promoCode: 'WINTER10'));

        $this->assertTrue($result->promoCode?->isApplied());
        $this->assertSame(4500, $result->goodsTotal->toRubles());
    }

    // Неподходящий промокод не ломает расчёт: заказ считается без него, причина отказа — в результате.
    public function testRejectedPromoIsReportedAndNotApplied(): void
    {
        $result = $this->calculate(new Cart([new CartItem('mat', 1)], promoCode: 'WINTER10'));

        $this->assertSame(PromoCodeRejection::MinOrderAmountNotReached, $result->promoCode?->rejection);
        $this->assertSame([], $result->lines[0]->discounts);
        $this->assertSame(2500, $result->goodsTotal->toRubles());
    }

    // Бонусный порог считается после промокода: 7500 до промокода, 6750 после — ни подарка, ни бесплатной доставки.
    public function testBonusThresholdUsesTotalAfterPromo(): void
    {
        $result = $this->calculate(
            new Cart([new CartItem('dumbbells', 1), new CartItem('mat', 1)], promoCode: 'WINTER10'),
        );

        $this->assertSame(6750, $result->goodsTotal->toRubles());
        $this->assertNull($result->gift());
        $this->assertSame(390, $result->delivery->price->toRubles());
        $this->assertSame(7140, $result->total->toRubles());
    }

    // Экспресс-доставка платная и выше порога, подарок при этом всё равно положен; доставку получает оператор.
    public function testExpressDeliveryIsPaidButGiftIsGiven(): void
    {
        $result = $this->calculate(new Cart([new CartItem('dumbbells', 2)], DeliveryType::Express));

        $this->assertSame('shaker', $result->gift()?->product->id);
        $this->assertSame(790, $result->delivery->price->toRubles());
        $this->assertSame(['nutrition' => 790, 'merch' => 10000], $this->payments($result));
    }

    // Одинаковые позиции складываются в одну строку на месте первого появления (сумма ниже порога, подарка нет).
    public function testSameProductItemsAreMerged(): void
    {
        $result = $this->calculate(
            new Cart([new CartItem('whey', 1), new CartItem('shaker', 1), new CartItem('whey', 1)]),
        );

        $this->assertSame(
            ['whey' => [2, 2691, 5382], 'shaker' => [1, 590, 590]],
            $this->lines($result),
        );
    }

    // Акции проверяются на момент из часов: в январе декабрьская акция категории уже не действует.
    public function testMomentIsTakenFromClock(): void
    {
        $cart = new Cart([new CartItem('whey', 1)]);

        $this->assertSame(2691, $this->calculate($cart, '2026-12-31 23:59')->lines[0]->unitPrice->toRubles());
        $this->assertSame(2990, $this->calculate($cart, '2027-01-01 00:00')->lines[0]->unitPrice->toRubles());
    }

    /**
     * Без введённого промокода (или с пустым) проверки промокода в результате нет.
     *
     * @dataProvider emptyPromoProvider
     */
    public function testNoPromoCodeGivesNoCheck(?string $promoCode): void
    {
        $result = $this->calculate(new Cart([new CartItem('mat', 1)], promoCode: $promoCode));

        $this->assertNull($result->promoCode);
        $this->assertNull($result->toArray()['promoCode']);
    }

    public static function emptyPromoProvider(): array
    {
        return [
            'не передан' => [null],
            'пустая строка' => [''],
            'только пробелы' => ['   '],
        ];
    }

    // Неизвестный товар — ошибка входных данных.
    public function testUnknownProductFails(): void
    {
        $this->expectException(InvalidCartException::class);

        $this->calculate(new Cart([new CartItem('missing', 1)]));
    }

    // Пустая корзина — ошибка входных данных.
    public function testEmptyCartFails(): void
    {
        $this->expectException(InvalidCartException::class);

        new Cart([]);
    }

    // Нулевое количество — ошибка входных данных.
    public function testNonPositiveQuantityFails(): void
    {
        $this->expectException(InvalidCartException::class);

        new CartItem('whey', 0);
    }

    private function calculate(Cart $cart, string $moment = '2026-12-05 12:00'): CartResult
    {
        $settings = InMemorySettingsRepository::defaults();
        $products = new InMemoryProductRepository(
            new Product('whey', 'Протеин', Money::of(2990), 'nutrition', ['protein']),
            new Product('hoodie', 'Худи', Money::of(3990), 'merch', ['clothing']),
            new Product('dumbbells', 'Гантели', Money::of(5000), 'merch'),
            new Product('mat', 'Коврик', Money::of(2500), 'merch'),
            new Product('shaker', 'Шейкер', Money::of(590), 'merch'),
        );
        $categories = new InMemoryCategoryRepository(
            new Category(
                'protein',
                'Протеин',
                null,
                false,
                new CategoryPromotion(Percent::of(10), DateRange::fromStrings('2026-12-01', '2026-12-31')),
            ),
            new Category('clothing', 'Одежда'),
        );
        $promoCodes = new InMemoryPromoCodeRepository(new PromoCode(
            'WINTER10',
            Percent::of(10),
            DateRange::fromStrings('2026-12-01', '2027-02-28'),
            Money::of(5000),
        ));
        $legalEntities = new InMemoryLegalEntityRepository(
            new LegalEntity('nutrition', 'ООО «Спорт Нутришн»', '7701000001', true),
            new LegalEntity('merch', 'ООО «Спорт Мерч»', '7701000002'),
        );

        $calculator = new CartCalculator(
            FixedClock::at($moment),
            $products,
            new LinePricer(
                new CategoryPromotionDiscount(new CategoryTree($categories)),
                new RegisteredCustomerDiscount($settings),
                new PromoCodeDiscount(),
            ),
            new PromoCodeValidator($promoCodes),
            new GiftResolver($settings, $products),
            new DeliveryCalculator($settings),
            new PaymentSplitter($legalEntities),
        );

        return $calculator->calculate($cart);
    }

    /**
     * @return array<string, array{int, int, int}> id товара → [количество, цена за единицу, сумма]
     */
    private function lines(CartResult $result): array
    {
        $lines = [];

        foreach ($result->lines as $line) {
            $lines[$line->product->id] = [$line->quantity, $line->unitPrice->toRubles(), $line->total->toRubles()];
        }

        return $lines;
    }

    /**
     * @return array<string, int> id юрлица → сумма платежа
     */
    private function payments(CartResult $result): array
    {
        $payments = [];

        foreach ($result->payments as $payment) {
            $payments[$payment->legalEntity->id] = $payment->total->toRubles();
        }

        return $payments;
    }
}
