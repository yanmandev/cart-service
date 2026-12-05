<?php

declare(strict_types=1);

namespace app\tests\Unit\Repositories\Json;

use app\components\clock\FixedClock;
use app\components\storage\StorageException;
use app\models\cart\DeliveryType;
use app\repositories\json\JsonCategoryRepository;
use app\repositories\json\JsonLegalEntityRepository;
use app\repositories\json\JsonProductRepository;
use app\repositories\json\JsonPromoCodeRepository;
use app\repositories\json\JsonSettingsRepository;
use app\tests\Support\TempDataDir;
use Codeception\Test\Unit;

final class JsonRepositoriesTest extends Unit
{
    use TempDataDir;

    public function testProducts(): void
    {
        $repository = new JsonProductRepository($this->readerWith(['products.json' => [
            [
                'id' => 'whey',
                'name' => 'Протеин',
                'price' => 2990,
                'categoryIds' => ['protein'],
                'legalEntityId' => 'n',
            ],
        ]]));

        $product = $repository->find('whey');

        $this->assertNotNull($product);
        $this->assertSame(2990, $product->price->toRubles());
        $this->assertSame(['protein'], $product->categoryIds);
        $this->assertNull($repository->find('missing'));
        $this->assertCount(1, $repository->all());
    }

    public function testCategories(): void
    {
        $repository = new JsonCategoryRepository($this->readerWith(['categories.json' => [
            ['id' => 'nutrition', 'name' => 'Питание'],
            [
                'id' => 'protein',
                'name' => 'Протеин',
                'parentId' => 'nutrition',
                'hidden' => true,
                'promotion' => ['percent' => 10, 'from' => '2026-12-01', 'to' => '2026-12-31'],
            ],
        ]]));

        $category = $repository->find('protein');

        $this->assertNotNull($category);
        $this->assertTrue($category->hidden);
        $this->assertSame('nutrition', $category->parentId);
        $this->assertTrue($category->promotion?->isActiveOn(FixedClock::at('2026-12-05')->now()));
        $this->assertNull($repository->find('nutrition')?->promotion);
    }

    public function testCategoryWithUnknownParentIsRejected(): void
    {
        $repository = new JsonCategoryRepository($this->readerWith(['categories.json' => [
            ['id' => 'protein', 'name' => 'Протеин', 'parentId' => 'missing'],
        ]]));

        $this->expectException(StorageException::class);
        $this->expectExceptionMessage('unknown parent "missing"');

        $repository->all();
    }

    public function testLegalEntitiesAndDeliveryOperator(): void
    {
        $repository = new JsonLegalEntityRepository($this->readerWith(['legal_entities.json' => [
            ['id' => 'nutrition', 'name' => 'ООО «Питание»', 'inn' => '7701000001', 'deliveryOperator' => true],
            ['id' => 'merch', 'name' => 'ООО «Мерч»', 'inn' => '7701000002'],
        ]]));

        $this->assertSame('nutrition', $repository->deliveryOperator()->id);
        $this->assertFalse($repository->find('merch')?->deliveryOperator);
    }

    public function testExactlyOneDeliveryOperatorIsRequired(): void
    {
        $repository = new JsonLegalEntityRepository($this->readerWith(['legal_entities.json' => [
            ['id' => 'a', 'name' => 'A', 'inn' => '1', 'deliveryOperator' => true],
            ['id' => 'b', 'name' => 'B', 'inn' => '2', 'deliveryOperator' => true],
        ]]));

        $this->expectException(StorageException::class);

        $repository->all();
    }

    public function testPromoCodesAreCaseInsensitive(): void
    {
        $repository = new JsonPromoCodeRepository($this->readerWith(['promo_codes.json' => [
            [
                'code' => 'Winter10',
                'percent' => 10,
                'validFrom' => '2026-12-01',
                'validTo' => null,
                'minOrderAmount' => 5000,
            ],
        ]]));

        $code = $repository->findByCode(' winter10 ');

        $this->assertNotNull($code);
        $this->assertSame('WINTER10', $code->code);
        $this->assertSame(5000, $code->minOrderAmount?->toRubles());
        $this->assertNull($repository->findByCode('UNKNOWN'));
    }

    public function testSettings(): void
    {
        $repository = new JsonSettingsRepository($this->readerWith(['settings.json' => [
            'registeredCustomerDiscountPercent' => 5,
            'giftThreshold' => 7000,
            'giftProductId' => 'shaker',
            'deliveryPrices' => ['standard' => 390, 'express' => 790],
        ]]));

        $settings = $repository->get();

        $this->assertSame(5, $settings->registeredCustomerDiscount->toNumber());
        $this->assertSame(7000, $settings->giftThreshold->toRubles());
        $this->assertSame(790, $settings->deliveryPrice(DeliveryType::Express)->toRubles());
    }

    public function testSettingsWithoutDeliveryPriceAreRejected(): void
    {
        $repository = new JsonSettingsRepository($this->readerWith(['settings.json' => [
            'registeredCustomerDiscountPercent' => 5,
            'giftThreshold' => 7000,
            'giftProductId' => 'shaker',
            'deliveryPrices' => ['standard' => 390],
        ]]));

        $this->expectException(StorageException::class);
        $this->expectExceptionMessage('"express"');

        $repository->get();
    }

    public function testMissingRequiredFieldNamesRecord(): void
    {
        $repository = new JsonProductRepository($this->readerWith(['products.json' => [
            ['id' => 'ok', 'name' => 'OK', 'price' => 100, 'legalEntityId' => 'n'],
            ['id' => 'broken', 'name' => 'No price', 'legalEntityId' => 'n'],
        ]]));

        $this->expectException(StorageException::class);
        $this->expectExceptionMessage('Invalid record #1 in "products.json": Field "price" is required.');

        $repository->all();
    }

    public function testWrongFieldTypeIsRejected(): void
    {
        $repository = new JsonProductRepository($this->readerWith(['products.json' => [
            ['id' => 1, 'name' => 'Numeric id', 'price' => 100, 'legalEntityId' => 'n'],
        ]]));

        $this->expectException(StorageException::class);

        $repository->all();
    }

    public function testDuplicateIdIsRejected(): void
    {
        $repository = new JsonProductRepository($this->readerWith(['products.json' => [
            ['id' => 'a', 'name' => 'A', 'price' => 100, 'legalEntityId' => 'n'],
            ['id' => 'a', 'name' => 'A2', 'price' => 200, 'legalEntityId' => 'n'],
        ]]));

        $this->expectException(StorageException::class);
        $this->expectExceptionMessage('Duplicate key "a"');

        $repository->all();
    }
}
