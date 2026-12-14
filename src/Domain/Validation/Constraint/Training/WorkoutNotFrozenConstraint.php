<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use DateTimeImmutable;

/**
 * A finished workout is corrected the day it was finished only — counted where days are counted —
 * and is frozen from the next day on: what it earned stays. A workout in progress is never frozen,
 * however long ago it was started.
 */
final readonly class WorkoutNotFrozenConstraint
{
    public const string FROZEN = 'workout_frozen';

    /**
     * @param DateTimeImmutable           $today      today, as DayClockContractGateway::today() reads it:
     *                                                a calendar day in the timezone days are counted in
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(WorkoutDataModel $workout, DateTimeImmutable $today, array $violations = []): array
    {
        if (null === $workout->finishedAt) {
            return $violations;
        }

        $finishedOn = $workout->finishedAt->setTimezone($today->getTimezone())->format('Y-m-d');
        if ($finishedOn !== $today->format('Y-m-d')) {
            $violations['workout'][] = self::FROZEN;
        }

        return $violations;
    }
}
