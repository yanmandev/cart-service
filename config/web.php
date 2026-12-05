<?php

declare(strict_types=1);

use app\components\api\ApiResponseEnvelope;
use yii\helpers\ArrayHelper;
use yii\web\JsonParser;
use yii\web\JsonResponseFormatter;
use yii\web\Response;

return ArrayHelper::merge(require __DIR__ . '/common.php', [
    'id' => 'cart-service',
    'components' => [
        'request' => [
            'enableCookieValidation' => false,
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => JsonParser::class,
            ],
        ],
        'response' => [
            'format' => Response::FORMAT_JSON,
            'charset' => 'UTF-8',
            'formatters' => [
                Response::FORMAT_JSON => [
                    'class' => JsonResponseFormatter::class,
                    'prettyPrint' => YII_DEBUG,
                    'encodeOptions' => JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
                ],
            ],
            'on beforeSend' => [ApiResponseEnvelope::class, 'onBeforeSend'],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => require __DIR__ . '/routes.php',
        ],
    ],
]);
