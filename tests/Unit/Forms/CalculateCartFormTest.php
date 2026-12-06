<?php

declare(strict_types=1);

namespace app\tests\Unit\Forms;

use app\forms\CalculateCartForm;
use app\models\cart\DeliveryType;
use app\tests\Support\CartFixture;
use Codeception\Test\Unit;

final class CalculateCartFormTest extends Unit
{
    // Корректный запрос проходит проверку и превращается в корзину со всеми полями.
    public function testValidRequestBuildsCart(): void
    {
        $form = $this->form([
            'items' => [['productId' => 'whey', 'quantity' => 2], ['productId' => 'mat', 'quantity' => 1]],
            'deliveryType' => 'express',
            'registeredCustomer' => true,
            'promoCode' => 'WINTER10',
        ]);

        $this->assertTrue($form->validate(), json_encode($form->getErrors(), JSON_UNESCAPED_UNICODE));

        $cart = $form->toCart();
        $this->assertSame(['whey', 'mat'], array_map(static fn ($item): string => $item->productId, $cart->items));
        $this->assertSame(2, $cart->items[0]->quantity);
        $this->assertSame(DeliveryType::Express, $cart->deliveryType);
        $this->assertTrue($cart->registeredCustomer);
        $this->assertSame('WINTER10', $cart->promoCode);
    }

    // Необязательные поля получают значения по умолчанию: обычная доставка, гость, без промокода.
    public function testDefaults(): void
    {
        $form = $this->form(['items' => [['productId' => 'whey', 'quantity' => 1]]]);

        $this->assertTrue($form->validate());

        $cart = $form->toCart();
        $this->assertSame(DeliveryType::Standard, $cart->deliveryType);
        $this->assertFalse($cart->registeredCustomer);
        $this->assertFalse($cart->hasPromoCode());
    }

    /**
     * Неверное значение даёт ошибку именно у своего поля.
     *
     * @dataProvider invalidProvider
     * @param array<string, mixed> $data
     */
    public function testInvalidFieldGetsError(array $data, string $field): void
    {
        $form = $this->form($data + ['items' => [['productId' => 'whey', 'quantity' => 1]]]);

        $this->assertFalse($form->validate());
        $this->assertArrayHasKey($field, $form->getErrors(), json_encode($form->getErrors(), JSON_UNESCAPED_UNICODE));
    }

    public static function invalidProvider(): array
    {
        $item = static fn (mixed $productId, mixed $quantity): array => [
            'items' => [['productId' => $productId, 'quantity' => $quantity]],
        ];

        return [
            'нет позиций' => [['items' => []], 'items'],
            'позиции не списком' => [['items' => ['a' => ['productId' => 'whey', 'quantity' => 1]]], 'items'],
            'позиция не объект' => [['items' => ['whey']], 'items.0'],
            'пустой id товара' => [$item('', 1), 'items.0.productId'],
            'неизвестный товар' => [$item('missing', 1), 'items.0.productId'],
            'нулевое количество' => [$item('whey', 0), 'items.0.quantity'],
            'количество строкой' => [$item('whey', '2'), 'items.0.quantity'],
            'дробное количество' => [$item('whey', 1.5), 'items.0.quantity'],
            'слишком большое количество' => [$item('whey', 1000), 'items.0.quantity'],
            'неизвестная доставка' => [['deliveryType' => 'drone'], 'deliveryType'],
            'статус покупателя строкой' => [['registeredCustomer' => 'yes'], 'registeredCustomer'],
            'статус покупателя единицей' => [['registeredCustomer' => 1], 'registeredCustomer'],
            'промокод числом' => [['promoCode' => 123], 'promoCode'],
        ];
    }

    // Ошибка во второй позиции привязывается к её индексу, первая позиция ошибок не получает.
    public function testErrorIsBoundToItemIndex(): void
    {
        $form = $this->form(['items' => [
            ['productId' => 'whey', 'quantity' => 1],
            ['productId' => 'mat', 'quantity' => -1],
        ]]);

        $this->assertFalse($form->validate());
        $this->assertSame(['items.1.quantity'], array_keys($form->getErrors()));
    }

    // Позиций больше лимита — одна ошибка на весь список, без проверки каждой позиции.
    public function testTooManyItems(): void
    {
        $items = array_fill(0, CalculateCartForm::MAX_ITEMS + 1, ['productId' => 'whey', 'quantity' => 1]);
        $form = $this->form(['items' => $items]);

        $this->assertFalse($form->validate());
        $this->assertSame(['items'], array_keys($form->getErrors()));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function form(array $data): CalculateCartForm
    {
        $form = new CalculateCartForm(CartFixture::products());
        $form->load($data, '');

        return $form;
    }
}
