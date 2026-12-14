<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutExerciseDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutExerciseInWorkoutConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;
use DateTimeImmutable;

/**
 * What `DeleteWorkoutExerciseUseCase` checks before it acts: that the workout is the caller's.
 */
final readonly class DeleteWorkoutExerciseValidator
{
    public const string ERROR_CODE = 'delete_workout_exercise_invalid';

    /**
     * @param DateTimeImmutable $today today, as DayClockContractGateway::today() reads it
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, WorkoutDataModel $workout, WorkoutExerciseDataModel $exercise, DateTimeImmutable $today): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $workout->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        // Alone as well: nothing is said about what another workout holds.
        $part = WorkoutExerciseInWorkoutConstraint::validate($exercise, $workout);
        if ([] !== $part) {
            throw new ValidationException(self::ERROR_CODE, $part);
        }

        // Alone as well: once the workout is frozen, nothing about the request matters.
        $frozen = WorkoutNotFrozenConstraint::validate($workout, $today);
        if ([] !== $frozen) {
            throw new ValidationException(self::ERROR_CODE, $frozen);
        }
    }
}
