<?php

/**
 * Общая конфигурация для web-, консольного и тестового приложений.
 */

declare(strict_types=1);

return [
    'basePath' => dirname(__DIR__),
    'name' => $_ENV['APP_NAME'] ?? 'cart-service',
    'timeZone' => $_ENV['APP_TIMEZONE'] ?? 'Europe/Moscow',
    'language' => $_ENV['APP_LANGUAGE'] ?? 'ru-RU',
    'bootstrap' => ['log'],
    'container' => require __DIR__ . '/container.php',
    'components' => [
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
    ],
    'params' => require __DIR__ . '/params.php',
];
