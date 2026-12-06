<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\components\api\ApiController;
use app\forms\CalculateCartForm;
use app\models\cart\InvalidCartException;
use app\repositories\ProductRepositoryInterface;
use app\services\CartCalculator;
use yii\base\Module;

/**
 * Расчёт корзины: POST /api/cart/calculate
 */
final class CartController extends ApiController
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        string $id,
        Module $module,
        private readonly CartCalculator $calculator,
        private readonly ProductRepositoryInterface $products,
        array $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    protected function verbs(): array
    {
        return [
            'calculate' => ['POST'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function actionCalculate(): array
    {
        $form = new CalculateCartForm($this->products);
        $form->load((array) $this->request->getBodyParams(), '');

        if (!$form->validate()) {
            return $this->validationError($form->getErrors());
        }

        try {
            return $this->calculator->calculate($form->toCart())->toArray();
        } catch (InvalidCartException $e) {
            // Страховка: форма уже проверила корзину, но правило могло сработать только в домене.
            return $this->validationError(['items' => [$e->getMessage()]]);
        }
    }
}
