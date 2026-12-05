<?php

declare(strict_types=1);

$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'test';

defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_DEBUG') or define('YII_DEBUG', true);

require __DIR__ . '/../config/bootstrap.php';
