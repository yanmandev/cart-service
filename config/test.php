<?php

/**
 * Test application configuration (used by Codeception Yii2 module).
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
