<?php

declare(strict_types=1);

namespace app\tests\Unit\Components\Clock;

use app\components\clock\ClockInterface;
use app\components\clock\FixedClock;
use Codeception\Test\Unit;
use Yii;

final class ClockTest extends Unit
{
    // DI-контейнер отдаёт системные часы в московском часовом поясе.
    public function testContainerProvidesMoscowSystemClock(): void
    {
        $clock = Yii::$container->get(ClockInterface::class);

        $this->assertSame('Europe/Moscow', $clock->now()->getTimezone()->getName());
    }

    // FixedClock всегда возвращает один и тот же заданный момент.
    public function testFixedClockIsFrozen(): void
    {
        $clock = FixedClock::at('2026-12-05 12:00:00');

        $this->assertSame('2026-12-05T12:00:00+03:00', $clock->now()->format(DATE_ATOM));
        $this->assertSame($clock->now(), $clock->now());
    }
}
