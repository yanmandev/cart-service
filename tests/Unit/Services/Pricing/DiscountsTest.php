<?php

declare(strict_types=1);

namespace app\tests\Unit\Services\Pricing;

use app\components\clock\FixedClock;
use app\models\cart\DiscountType;
use app\models\catalog\Category;
use app\models\catalog\CategoryPromotion;
use app\models\catalog\Product;
use app\models\promo\PromoCode;
use app\models\shared\DateRange;
use app\models\shared\Money;
use app\models\shared\Percent;
use app\services\CategoryTree;
use app\services\pricing\CategoryPromotionDiscount;
use app\services\pricing\PricingContext;
use app\services\pricing\PromoCodeDiscount;
use app\services\pricing\RegisteredCustomerDiscount;
use app\tests\Support\Repository\InMemoryCategoryRepository;
use app\tests\Support\Repository\InMemorySettingsRepository;
use Codeception\Test\Unit;

/**
 * Отдельные правила скидок. Дерево категорий в тестах:
 *
 *   protein (10%)
 *   └── whey
 *   clothing (20%)
 *   sale (20%)
 *   vitamins
 */
final class DiscountsTest extends Unit
{
    private CategoryPromotionDiscount $categoryDiscount;
    private PricingContext $context;

    protected function _before(): void
    {
        $december = DateRange::fromStrings('2026-12-01', '2026-12-31');

        $this->categoryDiscount = new CategoryPromotionDiscount(new CategoryTree(new InMemoryCategoryRepository(
            new Category('protein', 'Протеин', null, false, new CategoryPromotion(Percent::of(10), $december)),
            new Category('whey', 'Сывороточный протеин', 'protein'),
            new Category('clothing', 'Одежда', null, false, new CategoryPromotion(Percent::of(20), $december)),
            new Category('sale', 'Распродажа', null, false, new CategoryPromotion(Percent::of(20), $december)),
            new Category('vitamins', 'Витамины'),
        )));
        $this->context = new PricingContext(FixedClock::at('2026-12-05 12:00')->now());
    }

    // Из нескольких акций категорий выбирается одна — с наибольшим процентом.
    public function testCategoryDiscountTakesMaxPromotion(): void
    {
        $discount = $this->categoryDiscount->discountFor($this->product(['whey', 'clothing']), $this->context);

        $this->assertSame(DiscountType::CategoryPromotion, $discount?->type);
        $this->assertEquals(Percent::of(20), $discount->percent);
        $this->assertSame('clothing', $discount->source);
    }

    // При равных процентах остаётся акция первой найденной категории.
    public function testCategoryDiscountKeepsFirstOnTie(): void
    {
        $discount = $this->categoryDiscount->discountFor($this->product(['sale', 'clothing']), $this->context);

        $this->assertSame('sale', $discount?->source);
    }

    // Без действующих акций скидки по категории нет.
    public function testCategoryDiscountIsNullWithoutPromotions(): void
    {
        $this->assertNull($this->categoryDiscount->discountFor($this->product(['vitamins']), $this->context));
    }

    // Зарегистрированный покупатель получает процент из настроек.
    public function testRegisteredCustomerGetsDiscount(): void
    {
        $rule = new RegisteredCustomerDiscount(InMemorySettingsRepository::defaults());
        $context = new PricingContext($this->context->moment, registeredCustomer: true);

        $discount = $rule->discountFor($this->product([]), $context);

        $this->assertSame(DiscountType::RegisteredCustomer, $discount?->type);
        $this->assertEquals(Percent::of(5), $discount->percent);
    }

    // Гость скидку покупателя не получает.
    public function testGuestGetsNoCustomerDiscount(): void
    {
        $rule = new RegisteredCustomerDiscount(InMemorySettingsRepository::defaults());

        $this->assertNull($rule->discountFor($this->product([]), $this->context));
    }

    // Нулевой процент в настройках не добавляет пустую скидку в список применённых.
    public function testZeroCustomerDiscountIsSkipped(): void
    {
        $rule = new RegisteredCustomerDiscount(InMemorySettingsRepository::defaults(customerDiscountPercent: 0));
        $context = new PricingContext($this->context->moment, registeredCustomer: true);

        $this->assertNull($rule->discountFor($this->product([]), $context));
    }

    // Промокод из контекста даёт свой процент, источник скидки — код промокода.
    public function testPromoCodeDiscountUsesPromoFromContext(): void
    {
        $promo = new PromoCode('WINTER10', Percent::of(10), DateRange::unbounded());

        $discount = (new PromoCodeDiscount())->discountFor($this->product([]), $this->context->withPromoCode($promo));

        $this->assertSame(DiscountType::PromoCode, $discount?->type);
        $this->assertEquals(Percent::of(10), $discount->percent);
        $this->assertSame('WINTER10', $discount->source);
    }

    // Без промокода в контексте скидки по промокоду нет.
    public function testNoPromoCodeNoDiscount(): void
    {
        $this->assertNull((new PromoCodeDiscount())->discountFor($this->product([]), $this->context));
    }

    /**
     * @param list<string> $categoryIds
     */
    private function product(array $categoryIds): Product
    {
        return new Product('item', 'Товар', Money::of(1000), 'nutrition', $categoryIds);
    }
}
