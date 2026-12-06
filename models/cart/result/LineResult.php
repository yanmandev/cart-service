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
     * @param bool $gift подарок за бонусный порог: цена 0, скидок нет
     */
    public function __construct(
        public Product $product,
        public int $quantity,
        public Money $unitPrice,
        public Money $total,
        public array $discounts = [],
        public bool $gift = false,
    ) {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be positive.');
        }
    }

    /**
     * Строка подарка: одна штука бесплатно.
     */
    public static function gift(Product $product): self
    {
        return new self($product, 1, Money::zero(), Money::zero(), [], true);
    }

    /**
     * Цена за единицу до скидок.
     */
    public function basePrice(): Money
    {
        return $this->product->price;
    }

    /**
     * Сумма строки до скидок. У подарка — 0: покупатель за него не платит и скидку на него не получает.
     */
    public function baseTotal(): Money
    {
        return $this->gift ? Money::zero() : $this->basePrice()->multiply($this->quantity);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'productId' => $this->product->id,
            'name' => $this->product->name,
            'legalEntityId' => $this->product->legalEntityId,
            'quantity' => $this->quantity,
            'basePrice' => $this->basePrice()->toRubles(),
            'unitPrice' => $this->unitPrice->toRubles(),
            'total' => $this->total->toRubles(),
            'gift' => $this->gift,
            'discounts' => array_map(static fn (AppliedDiscount $d): array => $d->toArray(), $this->discounts),
        ];
    }
}
