<?php

declare(strict_types=1);

namespace app\repositories\json;

use app\components\storage\JsonFileReader;
use app\components\storage\StorageException;
use app\models\shared\Money;
use app\models\shared\Percent;
use app\models\ShopSettings;
use app\repositories\SettingsRepositoryInterface;
use InvalidArgumentException;
use TypeError;

final class JsonSettingsRepository implements SettingsRepositoryInterface
{
    private const FILE = 'settings.json';

    private ?ShopSettings $settings = null;

    public function __construct(private readonly JsonFileReader $reader)
    {
    }

    public function get(): ShopSettings
    {
        return $this->settings ??= $this->load();
    }

    private function load(): ShopSettings
    {
        $data = $this->reader->read(self::FILE);

        try {
            return new ShopSettings(
                registeredCustomerDiscount: Percent::of($data['registeredCustomerDiscountPercent'] ?? ''),
                bonusThreshold: Money::of($data['bonusThreshold'] ?? ''),
                giftProductId: $data['giftProductId'] ?? '',
                deliveryPrices: array_map(
                    static fn (int|string $price): Money => Money::of($price),
                    (array) ($data['deliveryPrices'] ?? []),
                ),
            );
        } catch (InvalidArgumentException | TypeError $e) {
            throw new StorageException(sprintf('Invalid data in "%s": %s', self::FILE, $e->getMessage()), 0, $e);
        }
    }
}
