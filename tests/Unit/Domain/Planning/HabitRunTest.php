<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Planning;

use App\Domain\Planning\HabitRun;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * A run counts planned days kept one after the other; its length is in calendar days, from its
 * first planned day to the day asked about. December 2026: the 7th is a Monday.
 */
final class HabitRunTest extends TestCase
{
    public function testEveryDayKeptRunsFromTheFirstOfThem(): void
    {
        $kept = $this->kept('2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10');

        self::assertSame(4, (new HabitRun())->lengthOn(null, $kept, $this->day('2026-12-10')));
    }

    public function testAMissedPlannedDayBreaksTheRun(): void
    {
        $kept = $this->kept('2026-12-07', '2026-12-09', '2026-12-10');

        self::assertSame(2, (new HabitRun())->lengthOn(null, $kept, $this->day('2026-12-10')));
    }

    /** Today, not kept yet, is not over: the run stands, and counts today in its length. */
    public function testTodayNotKeptYetLeavesTheRunStanding(): void
    {
        $kept = $this->kept('2026-12-07', '2026-12-08', '2026-12-09');

        self::assertSame(4, (new HabitRun())->lengthOn(null, $kept, $this->day('2026-12-10')));
    }

    /** Planned on Mondays, Wednesdays and Fridays: the days between neither break nor extend it. */
    public function testUnplannedDaysNeitherBreakNorExtendIt(): void
    {
        $planned = $this->planned('2026-11-30', '2026-12-02', '2026-12-04', '2026-12-07', '2026-12-09');
        $kept = $this->kept('2026-12-02', '2026-12-04', '2026-12-07', '2026-12-09');

        // From Wednesday the 2nd to Wednesday the 9th: 8 calendar days, though only 4 were kept.
        self::assertSame(8, (new HabitRun())->lengthOn($planned, $kept, $this->day('2026-12-09')));
    }

    /** A day kept unplanned takes the run in progress as it stands, without extending it. */
    public function testADayKeptUnplannedReadsTheRunInProgress(): void
    {
        $planned = $this->planned('2026-12-07', '2026-12-09');
        $kept = $this->kept('2026-12-07', '2026-12-09', '2026-12-10');

        self::assertSame(4, (new HabitRun())->lengthOn($planned, $kept, $this->day('2026-12-10')));
    }

    public function testNoRunWithoutAPlannedDayKept(): void
    {
        $planned = $this->planned('2026-12-07', '2026-12-09');

        self::assertSame(0, (new HabitRun())->lengthOn($planned, [], $this->day('2026-12-09')));
        self::assertNull((new HabitRun())->startOn($planned, [], $this->day('2026-12-09')));
    }

    /** A planning that asks for no day yet — an entry starting tomorrow — has no run, kept days or not. */
    public function testAPlanningAskingForNoDayHasNoRun(): void
    {
        self::assertSame(0, (new HabitRun())->lengthOn([], $this->kept('2026-12-09', '2026-12-10'), $this->day('2026-12-10')));
    }

    /** @return array<string, true> */
    private function planned(string ...$days): array
    {
        return array_fill_keys($days, true);
    }

    /** @return array<string, bool> */
    private function kept(string ...$days): array
    {
        return array_fill_keys($days, true);
    }

    private function day(string $day): DateTimeImmutable
    {
        return new DateTimeImmutable($day);
    }
}
