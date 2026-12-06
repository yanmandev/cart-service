<?php

/**
 * Определения DI-контейнера, общие для всех приложений.
 */

declare(strict_types=1);

use app\components\clock\ClockInterface;
use app\components\clock\SystemClock;
use app\components\storage\JsonFileReader;
use app\repositories\CategoryRepositoryInterface;
use app\repositories\json\JsonCategoryRepository;
use app\repositories\json\JsonLegalEntityRepository;
use app\repositories\json\JsonProductRepository;
use app\repositories\json\JsonPromoCodeRepository;
use app\repositories\json\JsonSettingsRepository;
use app\repositories\LegalEntityRepositoryInterface;
use app\repositories\ProductRepositoryInterface;
use app\repositories\PromoCodeRepositoryInterface;
use app\repositories\SettingsRepositoryInterface;
use app\services\pricing\CategoryPromotionDiscount;
use app\services\pricing\LinePricer;
use app\services\pricing\PromoCodeDiscount;
use app\services\pricing\RegisteredCustomerDiscount;
use yii\di\Container;

$params = require __DIR__ . '/params.php';

return [
    'singletons' => [
        ClockInterface::class => static fn (): ClockInterface => new SystemClock(
            new DateTimeZone($_ENV['APP_TIMEZONE'] ?? 'Europe/Moscow'),
        ),
        JsonFileReader::class => static fn (): JsonFileReader => new JsonFileReader($params['dataPath']),

        ProductRepositoryInterface::class => JsonProductRepository::class,
        CategoryRepositoryInterface::class => JsonCategoryRepository::class,
        LegalEntityRepositoryInterface::class => JsonLegalEntityRepository::class,
        PromoCodeRepositoryInterface::class => JsonPromoCodeRepository::class,
        SettingsRepositoryInterface::class => JsonSettingsRepository::class,

        // Порядок важен: скидки применяются по очереди, каждая — к уже сниженной цене.
        LinePricer::class => static fn (Container $container): LinePricer => new LinePricer(
            $container->get(CategoryPromotionDiscount::class),
            $container->get(RegisteredCustomerDiscount::class),
            $container->get(PromoCodeDiscount::class),
        ),
    ],
];
