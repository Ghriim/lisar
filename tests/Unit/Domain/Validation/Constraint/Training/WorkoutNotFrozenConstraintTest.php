<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Constraint\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/** Today is 13 December 2026 in Paris — it began at 23:00 UTC the day before. */
final class WorkoutNotFrozenConstraintTest extends TestCase
{
    private const array FROZEN = ['workout' => [WorkoutNotFrozenConstraint::FROZEN]];

    public function testAWorkoutInProgressIsNeverFrozen(): void
    {
        $workout = new WorkoutDataModel();
        $workout->startedAt = new DateTimeImmutable('2026-12-01T18:00:00+00:00');

        self::assertSame([], WorkoutNotFrozenConstraint::validate($workout, $this->today()));
    }

    public function testAWorkoutFinishedTodayCanStillBeCorrected(): void
    {
        self::assertSame([], WorkoutNotFrozenConstraint::validate($this->finishedAt('2026-12-13T09:00:00+00:00'), $this->today()));
    }

    /** 23:30 UTC on the 12th is already the 13th in Paris. */
    public function testTheDayIsCountedWhereDaysAreCounted(): void
    {
        self::assertSame([], WorkoutNotFrozenConstraint::validate($this->finishedAt('2026-12-12T23:30:00+00:00'), $this->today()));
        self::assertSame(self::FROZEN, WorkoutNotFrozenConstraint::validate($this->finishedAt('2026-12-12T22:30:00+00:00'), $this->today()));
    }

    public function testAWorkoutFinishedBeforeTodayIsFrozen(): void
    {
        self::assertSame(self::FROZEN, WorkoutNotFrozenConstraint::validate($this->finishedAt('2026-12-10T19:00:00+00:00'), $this->today()));
    }

    public function testItAddsToTheViolationsAlreadyThere(): void
    {
        $violations = WorkoutNotFrozenConstraint::validate($this->finishedAt('2026-12-10T19:00:00+00:00'), $this->today(), ['name' => ['name_too_long']]);

        self::assertSame(['name_too_long'], $violations['name']);
        self::assertArrayHasKey('workout', $violations);
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-13', new DateTimeZone('Europe/Paris'));
    }

    private function finishedAt(string $moment): WorkoutDataModel
    {
        $workout = new WorkoutDataModel();
        $workout->startedAt = new DateTimeImmutable('2026-12-01T18:00:00+00:00');
        $workout->finishedAt = new DateTimeImmutable($moment);

        return $workout;
    }
}
