<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\Training\WorkoutFreeze;
use App\Infrastructure\Clock\DayClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/** Today is 13 December 2026 in Paris — it began at 23:00 UTC the day before. */
final class WorkoutFreezeTest extends TestCase
{
    private WorkoutFreeze $freeze;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freeze = new WorkoutFreeze(new DayClock(new MockClock(new DateTimeImmutable('2026-12-13T10:00:00+00:00')), 'Europe/Paris'));
    }

    public function testAWorkoutInProgressIsNeverFrozen(): void
    {
        $workout = new WorkoutDataModel();
        $workout->startedAt = new DateTimeImmutable('2026-12-01T18:00:00+00:00');

        self::assertFalse($this->freeze->isFrozen($workout));
    }

    public function testAWorkoutFinishedTodayCanStillBeCorrected(): void
    {
        self::assertFalse($this->freeze->isFrozen($this->finishedAt('2026-12-13T09:00:00+00:00')));
    }

    /** 23:30 UTC on the 12th is already the 13th in Paris. */
    public function testTheDayIsCountedWhereDaysAreCounted(): void
    {
        self::assertFalse($this->freeze->isFrozen($this->finishedAt('2026-12-12T23:30:00+00:00')));
        self::assertTrue($this->freeze->isFrozen($this->finishedAt('2026-12-12T22:30:00+00:00')));
    }

    public function testAWorkoutFinishedBeforeTodayIsFrozen(): void
    {
        self::assertTrue($this->freeze->isFrozen($this->finishedAt('2026-12-10T19:00:00+00:00')));
    }

    private function finishedAt(string $moment): WorkoutDataModel
    {
        $workout = new WorkoutDataModel();
        $workout->startedAt = new DateTimeImmutable('2026-12-01T18:00:00+00:00');
        $workout->finishedAt = new DateTimeImmutable($moment);

        return $workout;
    }
}
