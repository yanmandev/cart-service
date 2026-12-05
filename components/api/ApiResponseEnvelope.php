<?php

declare(strict_types=1);

namespace app\components\api;

use yii\base\Event;
use yii\web\Response;

/**
 * Оборачивает каждый JSON-ответ API в единый конверт:
 *
 * {
 *     "success": true,
 *     "status": 200,
 *     "data": {}
 * }
 *
 * Ошибки, которые рендерит обработчик ошибок Yii, оборачиваются так же, с `success: false`.
 */
final class ApiResponseEnvelope
{
    public static function onBeforeSend(Event $event): void
    {
        $response = $event->sender;

        if (!$response instanceof Response || $response->format !== Response::FORMAT_JSON) {
            return;
        }

        $response->data = self::wrap($response->getStatusCode(), $response->data);
    }

    /**
     * @return array{success: bool, status: int, data: mixed}
     */
    public static function wrap(int $status, mixed $data): array
    {
        return [
            'success' => $status >= 200 && $status < 300,
            'status' => $status,
            'data' => $data ?? new \stdClass(),
        ];
    }
}
