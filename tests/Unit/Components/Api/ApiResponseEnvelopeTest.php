<?php

declare(strict_types=1);

namespace app\tests\Unit\Components\Api;

use app\components\api\ApiResponseEnvelope;
use Codeception\Test\Unit;

final class ApiResponseEnvelopeTest extends Unit
{
    // Успешный ответ оборачивается в конверт с success = true и исходными данными.
    public function testWrapsSuccessfulResponse(): void
    {
        $result = ApiResponseEnvelope::wrap(200, ['message' => 'pong']);

        $this->assertSame(
            ['success' => true, 'status' => 200, 'data' => ['message' => 'pong']],
            $result,
        );
    }

    // Ответ с кодом ошибки получает success = false, данные сохраняются.
    public function testWrapsErrorResponse(): void
    {
        $result = ApiResponseEnvelope::wrap(404, ['message' => 'Page not found.']);

        $this->assertFalse($result['success']);
        $this->assertSame(404, $result['status']);
        $this->assertSame(['message' => 'Page not found.'], $result['data']);
    }

    // Пустые данные (null) превращаются в пустой JSON-объект {}.
    public function testNullDataBecomesEmptyObject(): void
    {
        $result = ApiResponseEnvelope::wrap(204, null);

        $this->assertTrue($result['success']);
        $this->assertSame('{}', json_encode($result['data']));
    }
}
