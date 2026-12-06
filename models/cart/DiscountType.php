<?php

declare(strict_types=1);

namespace app\models\cart;

/**
 * Вид скидки на строку корзины.
 */
enum DiscountType: string
{
    case CategoryPromotion = 'category_promotion';
    case RegisteredCustomer = 'registered_customer';
    case PromoCode = 'promo_code';
}
