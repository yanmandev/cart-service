<?php

declare(strict_types=1);

namespace app\tests\Support;

use app\components\clock\FixedClock;
use app\models\catalog\Category;
use app\models\catalog\CategoryPromotion;
use app\models\catalog\LegalEntity;
use app\models\catalog\Product;
use app\models\promo\PromoCode;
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

/**
 * Небольшой магазин в памяти для тестов расчёта корзины.
 *
 * Скидка покупателю 5%, бонусный порог 7000, подарок — shaker, доставка 390 / 790.
 * Категория protein — 10% в декабре 2026. Промокод WINTER10 — 10% с 2026-12-01 по 2027-02-28 от 5000.
 * Юрлица: nutrition (оператор доставки) и merch.
 */
final class CartFixture
{
    public static function products(): InMemoryProductRepository
    {
        return new InMemoryProductRepository(
            new Product('whey', 'Протеин', Money::of(2990), 'nutrition', ['protein']),
            new Product('hoodie', 'Худи', Money::of(3990), 'merch', ['clothing']),
            new Product('dumbbells', 'Гантели', Money::of(5000), 'merch'),
            new Product('mat', 'Коврик', Money::of(2500), 'merch'),
            new Product('shaker', 'Шейкер', Money::of(590), 'merch'),
        );
    }

    public static function calculator(string $moment = '2026-12-05 12:00'): CartCalculator
    {
        $settings = InMemorySettingsRepository::defaults();
        $products = self::products();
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

        return new CartCalculator(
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
    }
}
