<?php

declare(strict_types=1);

namespace app\models\cart;

/**
 * Корзина на расчёт: товары, способ доставки, статус покупателя и введённый промокод.
 */
final readonly class Cart
{
    /** @var list<CartItem> */
    public array $items;

    /**
     * @param list<CartItem> $items
     * @param string|null $promoCode код как ввёл покупатель; пустая строка равна отсутствию кода
     */
    public function __construct(
        array $items,
        public DeliveryType $deliveryType = DeliveryType::Standard,
        public bool $registeredCustomer = false,
        public ?string $promoCode = null,
    ) {
        if ($items === []) {
            throw new InvalidCartException('Cart is empty.');
        }

        $this->items = array_values($items);
    }

    public function hasPromoCode(): bool
    {
        return $this->promoCode !== null && trim($this->promoCode) !== '';
    }
}
