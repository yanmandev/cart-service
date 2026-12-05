<?php

declare(strict_types=1);

namespace app\controllers\api;

use app\components\api\ApiController;
use Yii;

/**
 * Проверка работоспособности API: GET /api/ping
 */
final class PingController extends ApiController
{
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
        return [
            'message' => 'pong',
            'service' => Yii::$app->name,
            'env' => YII_ENV,
            'time' => (new \DateTimeImmutable('now', new \DateTimeZone(Yii::$app->timeZone)))
                ->format(DATE_ATOM),
        ];
    }
}
