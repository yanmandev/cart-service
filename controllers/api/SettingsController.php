<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\components\api\ApiController;
use app\models\cart\DeliveryType;
use app\repositories\ProductRepositoryInterface;
use app\repositories\SettingsRepositoryInterface;
use yii\base\Module;

/**
 * Публичные условия магазина для витрины: GET /api/settings
 *
 * Скидка покупателю, бонусный порог с подарком и тарифы доставки.
 */
final class SettingsController extends ApiController
{
    private const DELIVERY_NAMES = [
        'standard' => 'Обычная',
        'express' => 'Экспресс',
    ];

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        string $id,
        Module $module,
        private readonly SettingsRepositoryInterface $settings,
        private readonly ProductRepositoryInterface $products,
        array $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    protected function verbs(): array
    {
        return [
            'index' => ['GET'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function actionIndex(): array
    {
        $settings = $this->settings->get();
        $gift = $this->products->find($settings->giftProductId);

        return [
            'registeredCustomerDiscountPercent' => $settings->registeredCustomerDiscount->toNumber(),
            'bonusThreshold' => $settings->bonusThreshold->toRubles(),
            'gift' => $gift === null ? null : [
                'productId' => $gift->id,
                'name' => $gift->name,
                'price' => $gift->price->toRubles(),
            ],
            'deliveryTypes' => array_map(
                static fn (DeliveryType $type): array => [
                    'type' => $type->value,
                    'name' => self::DELIVERY_NAMES[$type->value],
                    'price' => $settings->deliveryPrice($type)->toRubles(),
                    'canBeFree' => $type->canBeFree(),
                ],
                DeliveryType::cases(),
            ),
        ];
    }
}
