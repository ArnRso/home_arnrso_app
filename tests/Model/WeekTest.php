<?php

declare(strict_types=1);

namespace App\Tests\Model;

use App\Model\Week;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WeekTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDates(): iterable
    {
        yield 'monday' => ['2026-11-23', '2026-11-23'];
        yield 'wednesday' => ['2026-11-25 18:30', '2026-11-23'];
        yield 'sunday' => ['2026-11-29', '2026-11-23'];
        yield 'across years' => ['2027-01-01', '2026-12-28'];
    }

    #[DataProvider('provideDates')]
    public function testContainingStartsOnMonday(string $date, string $expectedStart): void
    {
        $week = Week::containing(new \DateTimeImmutable($date));

        $this->assertSame($expectedStart, $week->start->format('Y-m-d'));
        $this->assertSame('00:00', $week->start->format('H:i'));
    }

    public function testDaysAndBoundaries(): void
    {
        $week = Week::containing(new \DateTimeImmutable('2026-11-25'));

        $this->assertSame(
            ['2026-11-23', '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27', '2026-11-28', '2026-11-29'],
            array_map(static fn (\DateTimeImmutable $day): string => $day->format('Y-m-d'), $week->days())
        );
        $this->assertSame('2026-11-29', $week->end()->format('Y-m-d'));
        $this->assertSame('2026-11-16', $week->previous()->start->format('Y-m-d'));
        $this->assertSame('2026-11-30', $week->next()->start->format('Y-m-d'));
    }

    public function testFromDateStringFallsBackOnInvalidValue(): void
    {
        $fallback = new \DateTimeImmutable('2026-11-25');

        $this->assertSame('2026-12-07', Week::fromDateString('2026-12-09', $fallback)->start->format('Y-m-d'));
        $this->assertSame('2026-11-23', Week::fromDateString('not-a-date', $fallback)->start->format('Y-m-d'));
        $this->assertSame('2026-11-23', Week::fromDateString(null, $fallback)->start->format('Y-m-d'));
    }
}
