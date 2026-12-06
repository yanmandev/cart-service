<?php

declare(strict_types=1);

namespace app\services;

use app\models\cart\result\DeliveryResult;
use app\models\cart\result\LineResult;
use app\models\cart\result\PaymentResult;
use app\models\shared\Money;
use app\repositories\LegalEntityRepositoryInterface;
use UnexpectedValueException;

/**
 * Делит оплату заказа на платежи по юрлицам.
 *
 * Товары оплачиваются своему продавцу, доставка — юрлицу-оператору доставки. Суммы строк
 * уже в целых рублях, поэтому остатков округления нет: сумма платежей всегда равна итогу заказа.
 * Нулевые платежи (юрлицу нечего платить) в результат не попадают.
 */
final class PaymentSplitter
{
    public function __construct(private readonly LegalEntityRepositoryInterface $legalEntities)
    {
    }

    /**
     * @param list<LineResult> $lines строки корзины, включая подарок с нулевой ценой
     * @return list<PaymentResult> в порядке юрлиц из справочника
     */
    public function split(array $lines, DeliveryResult $delivery): array
    {
        $goods = [];

        foreach ($lines as $line) {
            $entityId = $line->product->legalEntityId;

            if ($this->legalEntities->find($entityId) === null) {
                throw new UnexpectedValueException(sprintf(
                    'Legal entity "%s" of product "%s" not found.',
                    $entityId,
                    $line->product->id,
                ));
            }

            $goods[$entityId] = ($goods[$entityId] ?? Money::zero())->add($line->total);
        }

        $operatorId = $this->legalEntities->deliveryOperator()->id;
        $payments = [];

        foreach ($this->legalEntities->all() as $entity) {
            $payment = new PaymentResult(
                $entity,
                $goods[$entity->id] ?? Money::zero(),
                $entity->id === $operatorId ? $delivery->price : Money::zero(),
            );

            if (!$payment->total->isZero()) {
                $payments[] = $payment;
            }
        }

        return $payments;
    }
}
