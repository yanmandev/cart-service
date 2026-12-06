<?php

declare(strict_types=1);

namespace app\tests\Unit\Services;

use app\models\cart\DeliveryType;
use app\models\shared\Money;
use app\services\DeliveryCalculator;
use app\tests\Support\Repository\InMemorySettingsRepository;
use Codeception\Test\Unit;

final class DeliveryCalculatorTest extends Unit
{
    /**
     * Обычная доставка бесплатна от порога 7000 включительно, экспресс всегда по тарифу.
     *
     * @dataProvider deliveryProvider
     */
    public function testDeliveryPrice(DeliveryType $type, int $goodsTotal, int $expectedPrice, int $expectedBase): void
    {
        $calculator = new DeliveryCalculator(InMemorySettingsRepository::defaults());

        $delivery = $calculator->calculate($type, Money::of($goodsTotal));

        $this->assertSame($type, $delivery->type);
        $this->assertSame($expectedPrice, $delivery->price->toRubles());
        $this->assertSame($expectedBase, $delivery->basePrice->toRubles());
        $this->assertSame($expectedPrice === 0, $delivery->isFree());
    }

    public static function deliveryProvider(): array
    {
        return [
            'обычная ниже порога' => [DeliveryType::Standard, 6999, 390, 390],
            'обычная ровно на пороге' => [DeliveryType::Standard, 7000, 0, 390],
            'обычная выше порога' => [DeliveryType::Standard, 15000, 0, 390],
            'экспресс ниже порога' => [DeliveryType::Express, 1000, 790, 790],
            'экспресс выше порога' => [DeliveryType::Express, 15000, 790, 790],
        ];
    }
}
