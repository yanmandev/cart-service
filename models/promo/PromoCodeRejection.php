<?php

declare(strict_types=1);

namespace app\models\promo;

/**
 * Причина, по которой промокод не применён.
 */
enum PromoCodeRejection: string
{
    case NotFound = 'not_found';
    case NotActive = 'not_active';
    case MinOrderAmountNotReached = 'min_order_amount_not_reached';

    /**
     * Текст для покупателя.
     */
    public function message(): string
    {
        return match ($this) {
            self::NotFound => 'Промокод не найден.',
            self::NotActive => 'Срок действия промокода истёк или ещё не начался.',
            self::MinOrderAmountNotReached => 'Сумма заказа меньше минимальной для этого промокода.',
        };
    }
}
