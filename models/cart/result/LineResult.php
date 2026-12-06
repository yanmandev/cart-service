<?php

declare(strict_types=1);

namespace app\models\cart\result;

use app\models\catalog\Product;
use app\models\shared\Money;
use InvalidArgumentException;

/**
 * Рассчитанная строка корзины.
 *
 * Цена за единицу уже со всеми скидками и округлена до рубля, сумма строки = цена × количество.
 */
final readonly class LineResult
{
    /**
     * @param list<AppliedDiscount> $discounts в порядке применения
     */
    public function __construct(
        public Product $product,
        public int $quantity,
        public Money $unitPrice,
        public Money $total,
        public array $discounts = [],
    ) {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be positive.');
        }
    }

    /**
     * Цена за единицу до скидок.
     */
    public function basePrice(): Money
    {
        return $this->product->price;
    }
}
