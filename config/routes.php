<?php

declare(strict_types=1);

return [
    'api/ping' => 'api/ping/index',
    // Без указания метода в правиле: на GET VerbFilter ответит 405, а не 404.
    'api/cart/calculate' => 'api/cart/calculate',
];
