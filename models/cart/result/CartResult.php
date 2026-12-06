<?php

declare(strict_types=1);

namespace app\models\cart\result;

use app\models\promo\PromoCodeCheck;
use app\models\shared\Money;

/**
 * Итог расчёта корзины: строки (подарок — последней строкой), доставка, промокод, итоги и платежи.
 */
final readonly class CartResult
{
    /** Сумма товаров по базовым ценам, до скидок. */
    public Money $subtotal;
    /** Сумма товаров после всех скидок; от неё считается бонусный порог. */
    public Money $goodsTotal;
    /** Итог к оплате: товары + доставка. */
    public Money $total;

    /**
     * @param list<LineResult> $lines все строки, включая подарок
     * @param list<PaymentResult> $payments
     * @param PromoCodeCheck|null $promoCode результат проверки промокода; null — покупатель код не вводил
     */
    public function __construct(
        public array $lines,
        public DeliveryResult $delivery,
        public array $payments,
        public ?PromoCodeCheck $promoCode = null,
    ) {
        $subtotal = Money::zero();
        $goodsTotal = Money::zero();

        foreach ($lines as $line) {
            $subtotal = $subtotal->add($line->baseTotal());
            $goodsTotal = $goodsTotal->add($line->total);
        }

        $this->subtotal = $subtotal;
        $this->goodsTotal = $goodsTotal;
        $this->total = $goodsTotal->add($delivery->price);
    }

    /**
     * Скидка в рублях: разница между суммой товаров до и после скидок.
     */
    public function discountTotal(): Money
    {
        return $this->subtotal->subtract($this->goodsTotal);
    }

    public function gift(): ?LineResult
    {
        foreach ($this->lines as $line) {
            if ($line->gift) {
                return $line;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'items' => array_map(static fn (LineResult $line): array => $line->toArray(), $this->lines),
            'promoCode' => $this->promoCode?->toArray(),
            'delivery' => $this->delivery->toArray(),
            'totals' => [
                'subtotal' => $this->subtotal->toRubles(),
                'discount' => $this->discountTotal()->toRubles(),
                'goods' => $this->goodsTotal->toRubles(),
                'delivery' => $this->delivery->price->toRubles(),
                'total' => $this->total->toRubles(),
            ],
            'payments' => array_map(static fn (PaymentResult $payment): array => $payment->toArray(), $this->payments),
        ];
    }
}
