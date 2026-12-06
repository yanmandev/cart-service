<?php

declare(strict_types=1);

namespace app\services\pricing;

use app\models\promo\PromoCodeCheck;
use app\models\promo\PromoCodeRejection;
use app\models\shared\Money;
use app\repositories\PromoCodeRepositoryInterface;
use DateTimeInterface;

/**
 * Проверяет введённый промокод: существует, действует в момент расчёта, сумма заказа не меньше минимальной.
 *
 * Неподходящий промокод — не ошибка запроса: заказ считается без него, а причина уходит в ответ.
 */
final class PromoCodeValidator
{
    public function __construct(private readonly PromoCodeRepositoryInterface $promoCodes)
    {
    }

    /**
     * @param Money $orderAmount сумма товаров после акций и скидки покупателю, но до промокода
     */
    public function check(string $code, DateTimeInterface $moment, Money $orderAmount): PromoCodeCheck
    {
        $promoCode = $this->promoCodes->findByCode($code);

        if ($promoCode === null) {
            return PromoCodeCheck::rejected($code, PromoCodeRejection::NotFound);
        }

        if (!$promoCode->isValidOn($moment)) {
            return PromoCodeCheck::rejected($code, PromoCodeRejection::NotActive);
        }

        if (!$promoCode->meetsMinOrderAmount($orderAmount)) {
            return PromoCodeCheck::rejected($code, PromoCodeRejection::MinOrderAmountNotReached);
        }

        return PromoCodeCheck::applied($promoCode);
    }
}
