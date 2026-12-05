<?php

/**
 * Загружает переменные окружения и определяет константы Yii.
 *
 * Приоритет (от высшего к низшему):
 *   1. реальные переменные окружения (docker-compose, CI, shell);
 *   2. .env.{APP_ENV} — переопределения для окружения (например, .env.dev);
 *   3. .env — базовые значения (production).
 */

declare(strict_types=1);

use Dotenv\Dotenv;

$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';

$appEnv = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? (getenv('APP_ENV') ?: null);

if ($appEnv !== null && $appEnv !== '' && is_file($root . '/.env.' . $appEnv)) {
    Dotenv::createImmutable($root, '.env.' . $appEnv)->safeLoad();
}

Dotenv::createImmutable($root, '.env')->safeLoad();

$env = static fn (string $key, mixed $default = null): mixed => $_ENV[$key] ?? $_SERVER[$key] ?? $default;

defined('YII_ENV') or define('YII_ENV', (string) ($env('APP_ENV') ?: 'prod'));
defined('YII_DEBUG') or define(
    'YII_DEBUG',
    filter_var($env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
);

require_once $root . '/vendor/yiisoft/yii2/Yii.php';
