<?php

declare(strict_types=1);

namespace app\services;

use app\components\clock\ClockInterface;
use app\models\cart\Cart;
use app\models\cart\InvalidCartException;
use app\models\cart\result\CartResult;
use app\models\cart\result\LineResult;
use app\models\catalog\Product;
use app\models\promo\PromoCodeCheck;
use app\models\shared\Money;
use app\repositories\ProductRepositoryInterface;
use app\services\pricing\LinePricer;
use app\services\pricing\PricingContext;
use app\services\pricing\PromoCodeValidator;

/**
 * Расчёт корзины целиком. Порядок шагов:
 *
 * 1. Строки по акциям категорий и скидке покупателю — от этой суммы проверяется минимальная сумма промокода.
 * 2. Если промокод подходит — строки пересчитываются уже с ним.
 * 3. От суммы товаров после всех скидок — подарок и бесплатная доставка.
 * 4. Оплата делится на платежи по юрлицам.
 *
 * Момент расчёта берётся из часов один раз, чтобы все правила смотрели на одно и то же время.
 */
final class CartCalculator
{
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly ProductRepositoryInterface $products,
        private readonly LinePricer $linePricer,
        private readonly PromoCodeValidator $promoCodeValidator,
        private readonly GiftResolver $giftResolver,
        private readonly DeliveryCalculator $deliveryCalculator,
        private readonly PaymentSplitter $paymentSplitter,
    ) {
    }

    /**
     * @throws InvalidCartException если в корзине неизвестный товар
     */
    public function calculate(Cart $cart): CartResult
    {
        $items = $this->resolveItems($cart);
        $context = new PricingContext($this->clock->now(), $cart->registeredCustomer);

        $lines = $this->priceLines($items, $context);
        $promoCheck = null;

        if ($cart->hasPromoCode()) {
            $promoCheck = $this->promoCodeValidator->check((string) $cart->promoCode, $context->moment, $this->sum($lines));

            if ($promoCheck->isApplied()) {
                $lines = $this->priceLines($items, $context->withPromoCode($promoCheck->promoCode()));
            }
        }

        $goodsTotal = $this->sum($lines);
        $gift = $this->giftResolver->resolve($goodsTotal);

        if ($gift !== null) {
            $lines[] = LineResult::gift($gift);
        }

        $delivery = $this->deliveryCalculator->calculate($cart->deliveryType, $goodsTotal);

        return new CartResult($lines, $delivery, $this->paymentSplitter->split($lines, $delivery), $promoCheck);
    }

    /**
     * Находит товары и складывает количество одинаковых позиций (порядок — по первому появлению).
     *
     * @return list<array{Product, int}>
     */
    private function resolveItems(Cart $cart): array
    {
        $items = [];

        foreach ($cart->items as $item) {
            $product = $this->products->find($item->productId)
                ?? throw new InvalidCartException(sprintf('Product "%s" not found.', $item->productId));

            $quantity = ($items[$product->id][1] ?? 0) + $item->quantity;
            $items[$product->id] = [$product, $quantity];
        }

        return array_values($items);
    }

    /**
     * @param list<array{Product, int}> $items
     * @return list<LineResult>
     */
    private function priceLines(array $items, PricingContext $context): array
    {
        return array_map(
            fn (array $item): LineResult => $this->linePricer->price($item[0], $item[1], $context),
            $items,
        );
    }

    /**
     * @param list<LineResult> $lines
     */
    private function sum(array $lines): Money
    {
        return array_reduce($lines, static fn (Money $sum, LineResult $line): Money => $sum->add($line->total), Money::zero());
    }
}
