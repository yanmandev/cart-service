<?php

declare(strict_types=1);

return [
    'api/ping' => 'api/ping/index',
    'api/products' => 'api/product/index',
    'api/settings' => 'api/settings/index',
    // Без указания метода в правиле: на GET VerbFilter ответит 405, а не 404.
    'api/cart/calculate' => 'api/cart/calculate',
];
