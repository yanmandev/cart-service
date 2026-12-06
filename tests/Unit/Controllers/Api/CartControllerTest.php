<?php

declare(strict_types=1);

namespace app\tests\Unit\Controllers\Api;

use app\controllers\api\CartController;
use app\tests\Support\CartFixture;
use Codeception\Test\Unit;
use Yii;

final class CartControllerTest extends Unit
{
    // Корректный запрос — 200 и полный расчёт: строки с подарком, промокод, доставка, итоги и платежи.
    public function testCalculateReturnsCartResult(): void
    {
        $data = $this->calculate([
            'items' => [['productId' => 'whey', 'quantity' => 2], ['productId' => 'hoodie', 'quantity' => 1]],
            'registeredCustomer' => true,
            'promoCode' => 'winter10',
        ]);

        $this->assertSame(200, Yii::$app->response->statusCode);
        $this->assertSame(['whey', 'hoodie', 'shaker'], array_column($data['items'], 'productId'));
        $this->assertTrue($data['promoCode']['applied']);
        $this->assertTrue($data['delivery']['free']);
        $this->assertSame(8013, $data['totals']['total']);
        $this->assertSame([4602, 3411], array_column($data['payments'], 'total'));
    }

    // Неподходящий промокод — не ошибка: 200, расчёт без промокода и причина отказа в ответе.
    public function testRejectedPromoCodeIsNotAnError(): void
    {
        $data = $this->calculate(['items' => [['productId' => 'mat', 'quantity' => 1]], 'promoCode' => 'WINTER10']);

        $this->assertSame(200, Yii::$app->response->statusCode);
        $this->assertFalse($data['promoCode']['applied']);
        $this->assertSame('min_order_amount_not_reached', $data['promoCode']['rejection']['reason']);
        $this->assertSame(2890, $data['totals']['total']);
    }

    // Ошибка во входных данных — 422 с сообщением и ошибками по полям.
    public function testInvalidRequestReturns422(): void
    {
        $data = $this->calculate([
            'items' => [['productId' => 'missing', 'quantity' => 1]],
            'deliveryType' => 'drone',
        ]);

        $this->assertSame(422, Yii::$app->response->statusCode);
        $this->assertSame('Ошибка в данных запроса.', $data['message']);
        $this->assertSame(['items.0.productId', 'deliveryType'], array_keys($data['errors']));
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function calculate(array $body): array
    {
        Yii::$app->request->setBodyParams($body);

        $controller = new CartController('cart', Yii::$app, CartFixture::calculator(), CartFixture::products());

        return $controller->actionCalculate();
    }
}
