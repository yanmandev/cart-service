<?php

declare(strict_types=1);

namespace app\models\cart;

enum DeliveryType: string
{
    case Standard = 'standard';
    case Express = 'express';

    /**
     * Экспресс-доставка не бывает бесплатной при любой сумме заказа.
     */
    public function canBeFree(): bool
    {
        return $this === self::Standard;
    }
}
