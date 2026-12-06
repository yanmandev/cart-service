<?php

declare(strict_types=1);

namespace app\tests\Unit\Services;

use app\models\cart\DeliveryType;
use app\models\cart\result\DeliveryResult;
use app\models\cart\result\LineResult;
use app\models\cart\result\PaymentResult;
use app\models\catalog\LegalEntity;
use app\models\catalog\Product;
use app\models\shared\Money;
use app\services\PaymentSplitter;
use app\tests\Support\Repository\InMemoryLegalEntityRepository;
use Codeception\Test\Unit;
use UnexpectedValueException;

/**
 * Юрлица в тестах: nutrition — оператор доставки, merch — нет.
 */
final class PaymentSplitterTest extends Unit
{
    private PaymentSplitter $splitter;

    protected function _before(): void
    {
        $this->splitter = new PaymentSplitter(new InMemoryLegalEntityRepository(
            new LegalEntity('nutrition', 'ООО «Спорт Нутришн»', '7701000001', true),
            new LegalEntity('merch', 'ООО «Спорт Мерч»', '7701000002'),
        ));
    }

    // Товары оплачиваются своему продавцу, доставка — оператору доставки; сумма платежей равна итогу.
    public function testGoodsGoToSellerAndDeliveryToOperator(): void
    {
        $payments = $this->splitter->split(
            [$this->line('nutrition', 2301, 2), $this->line('merch', 2729), $this->line('nutrition', 761)],
            $this->delivery(790),
        );

        $this->assertSame(
            [
                'nutrition' => [5363, 790, 6153],
                'merch' => [2729, 0, 2729],
            ],
            $this->summary($payments),
        );
    }

    // Порядок платежей задаёт справочник юрлиц, а не порядок товаров в корзине.
    public function testPaymentsFollowLegalEntityOrder(): void
    {
        $payments = $this->splitter->split(
            [$this->line('merch', 1000), $this->line('nutrition', 500)],
            $this->delivery(0),
        );

        $this->assertSame(['nutrition', 'merch'], array_keys($this->summary($payments)));
    }

    // Юрлицу, которому нечего платить, платёж не создаётся.
    public function testZeroPaymentIsOmitted(): void
    {
        $payments = $this->splitter->split([$this->line('nutrition', 890)], $this->delivery(390));

        $this->assertSame(['nutrition' => [890, 390, 1280]], $this->summary($payments));
    }

    // Если товары только у одного юрлица, а доставка платная, оператор получает платёж только за доставку.
    public function testOperatorGetsDeliveryOnlyPayment(): void
    {
        $payments = $this->splitter->split([$this->line('merch', 2790)], $this->delivery(390));

        $this->assertSame(
            [
                'nutrition' => [0, 390, 390],
                'merch' => [2790, 0, 2790],
            ],
            $this->summary($payments),
        );
    }

    // Подарок с нулевой ценой не создаёт платёж своему продавцу.
    public function testGiftDoesNotCreatePayment(): void
    {
        $payments = $this->splitter->split(
            [$this->line('nutrition', 7500), $this->line('merch', 0)],
            $this->delivery(0),
        );

        $this->assertSame(['nutrition' => [7500, 0, 7500]], $this->summary($payments));
    }

    // Товар неизвестного юрлица — исключение, а не потерянные деньги.
    public function testUnknownLegalEntityFails(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->splitter->split([$this->line('unknown', 100)], $this->delivery(0));
    }

    private function line(string $legalEntityId, int $unitPrice, int $quantity = 1): LineResult
    {
        $product = new Product('item-' . $legalEntityId, 'Товар', Money::of($unitPrice), $legalEntityId);
        $price = Money::of($unitPrice);

        return new LineResult($product, $quantity, $price, $price->multiply($quantity));
    }

    private function delivery(int $price): DeliveryResult
    {
        return new DeliveryResult(DeliveryType::Standard, Money::of($price), Money::of(390));
    }

    /**
     * @param list<PaymentResult> $payments
     * @return array<string, array{int, int, int}> id юрлица → [товары, доставка, итог]
     */
    private function summary(array $payments): array
    {
        $result = [];

        foreach ($payments as $payment) {
            $result[$payment->legalEntity->id] = [
                $payment->goods->toRubles(),
                $payment->delivery->toRubles(),
                $payment->total->toRubles(),
            ];
        }

        return $result;
    }
}
