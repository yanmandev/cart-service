<?php

declare(strict_types=1);

namespace app\tests\Unit\Services;

use app\models\catalog\Product;
use app\models\shared\Money;
use app\services\GiftResolver;
use app\tests\Support\Repository\InMemoryProductRepository;
use app\tests\Support\Repository\InMemorySettingsRepository;
use Codeception\Test\Unit;
use UnexpectedValueException;

final class GiftResolverTest extends Unit
{
    private GiftResolver $resolver;

    protected function _before(): void
    {
        $this->resolver = new GiftResolver(
            InMemorySettingsRepository::defaults(),
            new InMemoryProductRepository(new Product('shaker', 'Шейкер', Money::of(590), 'merch')),
        );
    }

    // Ниже порога подарка нет.
    public function testNoGiftBelowThreshold(): void
    {
        $this->assertNull($this->resolver->resolve(Money::of(6999)));
    }

    // Сумма, ровно равная порогу, даёт подарок из настроек.
    public function testGiftAtThreshold(): void
    {
        $this->assertSame('shaker', $this->resolver->resolve(Money::of(7000))?->id);
    }

    // Если товар-подарок из настроек отсутствует в каталоге — исключение, а не молчаливый пропуск.
    public function testMissingGiftProductFails(): void
    {
        $resolver = new GiftResolver(InMemorySettingsRepository::defaults(), new InMemoryProductRepository());

        $this->expectException(UnexpectedValueException::class);

        $resolver->resolve(Money::of(10000));
    }
}
