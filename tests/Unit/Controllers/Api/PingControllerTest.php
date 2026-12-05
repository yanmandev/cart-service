<?php

declare(strict_types=1);

namespace app\tests\Unit\Controllers\Api;

use app\controllers\api\PingController;
use Codeception\Test\Unit;
use Yii;

final class PingControllerTest extends Unit
{
    // Ping отвечает pong, окружением и временем по Москве (+03:00).
    public function testPingReturnsPong(): void
    {
        $controller = new PingController('ping', Yii::$app);

        $data = $controller->actionIndex();

        $this->assertSame('pong', $data['message']);
        $this->assertSame('test', $data['env']);
        $this->assertStringEndsWith('+03:00', $data['time']);
    }
}
