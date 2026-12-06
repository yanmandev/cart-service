<?php

declare(strict_types=1);

namespace app\models\cart;

/**
 * Позиция входной корзины: какой товар и сколько штук.
 */
final readonly class CartItem
{
    public function __construct(
        public string $productId,
        public int $quantity,
    ) {
        if ($quantity <= 0) {
            throw new InvalidCartException(sprintf('Quantity of product "%s" must be positive.', $productId));
        }
    }
}
