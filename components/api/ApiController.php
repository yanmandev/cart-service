<?php

declare(strict_types=1);

namespace app\components\api;

use yii\filters\ContentNegotiator;
use yii\filters\VerbFilter;
use yii\rest\Controller;
use yii\web\Response;

/**
 * Базовый контроллер API: только JSON, без аутентификации.
 */
abstract class ApiController extends Controller
{
    public function behaviors(): array
    {
        return [
            'contentNegotiator' => [
                'class' => ContentNegotiator::class,
                'formats' => [
                    'application/json' => Response::FORMAT_JSON,
                ],
            ],
            'verbFilter' => [
                'class' => VerbFilter::class,
                'actions' => $this->verbs(),
            ],
        ];
    }

    /**
     * Ответ 422 с ошибками по полям; конверт добавит ApiResponseEnvelope.
     *
     * @param array<string, list<string>> $errors поле → сообщения
     * @return array{message: string, errors: array<string, list<string>>}
     */
    protected function validationError(array $errors, string $message = 'Ошибка в данных запроса.'): array
    {
        $this->response->setStatusCode(422);

        return [
            'message' => $message,
            'errors' => $errors,
        ];
    }
}
