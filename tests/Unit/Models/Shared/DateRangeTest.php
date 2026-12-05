<?php

declare(strict_types=1);

namespace app\tests\Unit\Models\Shared;

use app\models\shared\DateRange;
use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class DateRangeTest extends Unit
{
    // Обе границы периода включаются целиком, до последней секунды дня.
    public function testBoundsAreInclusive(): void
    {
        $range = DateRange::fromStrings('2026-12-01', '2026-12-31');

        $this->assertFalse($range->contains($this->moscow('2026-11-30 23:59:59')));
        $this->assertTrue($range->contains($this->moscow('2026-12-01 00:00:00')));
        $this->assertTrue($range->contains($this->moscow('2026-12-31 23:59:59')));
        $this->assertFalse($range->contains($this->moscow('2027-01-01 00:00:00')));
    }

    // Дата берётся в часовом поясе переданного момента, а не в UTC.
    public function testUsesCalendarDateOfGivenTimezone(): void
    {
        $range = DateRange::fromStrings('2026-12-01', '2026-12-31');

        // 2026-11-30 22:00 UTC — это уже 2026-12-01 01:00 по Москве.
        $utc = new DateTimeImmutable('2026-11-30 22:00:00', new DateTimeZone('UTC'));

        $this->assertFalse($range->contains($utc));
        $this->assertTrue($range->contains($utc->setTimezone(new DateTimeZone('Europe/Moscow'))));
    }

    // Открытые границы (null) не ограничивают период.
    public function testOpenBounds(): void
    {
        $this->assertTrue(DateRange::fromStrings(null, '2026-12-31')->contains($this->moscow('2000-01-01')));
        $this->assertTrue(DateRange::fromStrings('2026-01-01', null)->contains($this->moscow('2099-01-01')));
        $this->assertTrue(DateRange::unbounded()->contains($this->moscow('now')));
    }

    // Период, где начало позже конца, отклоняется.
    public function testRejectsInvertedRange(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DateRange::fromStrings('2026-12-31', '2026-12-01');
    }

    // Несуществующая дата (30 февраля) отклоняется.
    public function testRejectsInvalidDate(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DateRange::fromStrings('2026-02-30', null);
    }

    private function moscow(string $datetime): DateTimeImmutable
    {
        return new DateTimeImmutable($datetime, new DateTimeZone('Europe/Moscow'));
    }
}
