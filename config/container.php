<?php

/**
 * DI container definitions shared by all applications.
 */

declare(strict_types=1);

use app\components\clock\ClockInterface;
use app\components\clock\SystemClock;
use app\components\storage\JsonFileReader;

$params = require __DIR__ . '/params.php';

return [
    'singletons' => [
        ClockInterface::class => static fn (): ClockInterface => new SystemClock(
            new DateTimeZone($_ENV['APP_TIMEZONE'] ?? 'Europe/Moscow'),
        ),
        JsonFileReader::class => static fn (): JsonFileReader => new JsonFileReader($params['dataPath']),
    ],
];
