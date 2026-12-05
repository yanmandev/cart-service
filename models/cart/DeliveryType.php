<?php

declare(strict_types=1);

namespace app\models\cart;

enum DeliveryType: string
{
    case Standard = 'standard';
    case Express = 'express';

    /**
     * Express delivery is never free, whatever the order amount.
     */
    public function canBeFree(): bool
    {
        return $this === self::Standard;
    }
}
