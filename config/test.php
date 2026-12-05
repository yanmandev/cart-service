<?php

/**
 * Конфигурация тестового приложения (используется модулем Yii2 в Codeception).
 */

declare(strict_types=1);

use yii\helpers\ArrayHelper;

return ArrayHelper::merge(require __DIR__ . '/web.php', [
    'id' => 'cart-service-tests',
    'components' => [
        'urlManager' => [
            'showScriptName' => true,
        ],
    ],
]);
