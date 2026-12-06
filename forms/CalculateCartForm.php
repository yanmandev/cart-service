<?php

declare(strict_types=1);

namespace app\forms;

use app\models\cart\Cart;
use app\models\cart\CartItem;
use app\models\cart\DeliveryType;
use app\repositories\ProductRepositoryInterface;
use yii\base\Model;

/**
 * Запрос на расчёт корзины: проверяет входные данные и собирает из них Cart.
 *
 * {
 *     "items": [{"productId": "whey-gold-900", "quantity": 2}],
 *     "deliveryType": "standard",
 *     "registeredCustomer": true,
 *     "promoCode": "WINTER10"
 * }
 *
 * Ошибки позиций привязываются к полям вида items.0.quantity.
 */
final class CalculateCartForm extends Model
{
    public const MAX_ITEMS = 100;
    public const MAX_QUANTITY = 999;

    /** @var mixed список позиций; до проверки — что угодно из запроса */
    public mixed $items = null;
    public mixed $deliveryType = null;
    public mixed $registeredCustomer = null;
    public mixed $promoCode = null;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(private readonly ProductRepositoryInterface $products, array $config = [])
    {
        parent::__construct($config);
    }

    public function rules(): array
    {
        return [
            ['items', 'required', 'message' => 'Корзина пуста.'],
            ['items', 'validateItems'],
            ['deliveryType', 'default', 'value' => DeliveryType::Standard->value],
            [
                'deliveryType',
                'in',
                'range' => array_column(DeliveryType::cases(), 'value'),
                'strict' => true,
                'message' => 'Способ доставки должен быть одним из: standard, express.',
            ],
            ['registeredCustomer', 'default', 'value' => false],
            ['registeredCustomer', 'boolean', 'trueValue' => true, 'falseValue' => false, 'strict' => true],
            ['promoCode', 'string', 'max' => 64],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'items' => 'Позиции корзины',
            'deliveryType' => 'Способ доставки',
            'registeredCustomer' => 'Зарегистрированный покупатель',
            'promoCode' => 'Промокод',
        ];
    }

    public function validateItems(string $attribute): void
    {
        $items = $this->$attribute;

        if (!is_array($items) || !array_is_list($items)) {
            $this->addError($attribute, 'Позиции корзины должны быть списком.');

            return;
        }

        if (count($items) > self::MAX_ITEMS) {
            $this->addError($attribute, sprintf('В корзине не может быть больше %d позиций.', self::MAX_ITEMS));

            return;
        }

        foreach ($items as $index => $item) {
            $this->validateItem($item, "$attribute.$index");
        }
    }

    /**
     * Корзина для расчёта. Вызывать только после успешной validate().
     */
    public function toCart(): Cart
    {
        return new Cart(
            array_map(
                static fn (array $item): CartItem => new CartItem($item['productId'], $item['quantity']),
                $this->items,
            ),
            DeliveryType::from($this->deliveryType),
            $this->registeredCustomer,
            $this->promoCode,
        );
    }

    private function validateItem(mixed $item, string $field): void
    {
        if (!is_array($item)) {
            $this->addError($field, 'Позиция должна быть объектом с полями productId и quantity.');

            return;
        }

        $productId = $item['productId'] ?? null;

        if (!is_string($productId) || $productId === '') {
            $this->addError("$field.productId", 'Укажите id товара.');
        } elseif ($this->products->find($productId) === null) {
            $this->addError("$field.productId", sprintf('Товар «%s» не найден.', $productId));
        }

        $quantity = $item['quantity'] ?? null;

        if (!is_int($quantity) || $quantity < 1 || $quantity > self::MAX_QUANTITY) {
            $this->addError(
                "$field.quantity",
                sprintf('Количество должно быть целым числом от 1 до %d.', self::MAX_QUANTITY),
            );
        }
    }
}
