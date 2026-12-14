<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Training;

use App\Domain\DTO\DataModel\Training\SetTypeDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutExerciseDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Training\AddWorkoutSetDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutExerciseInWorkoutConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutSetMeasuresConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutSetTypeUsableConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutSetWeightPresentConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;
use DateTimeImmutable;

/**
 * `$exercise` is the movement the set is logged on; `$setType` the row behind the id asked for, if any.
 *
 * @extends AbstractBaseValidator<AddWorkoutSetDataInput>
 */
final readonly class AddWorkoutSetValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'add_workout_set_invalid';

    /**
     * @param DateTimeImmutable $today today, as DayClockContractGateway::today() reads it
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, WorkoutDataModel $workout, WorkoutExerciseDataModel $exercise, AddWorkoutSetDataInput $input, ?SetTypeDataModel $setType, DateTimeImmutable $today): void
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

        $violations = $this->getViolations($input);
        $violations = WorkoutSetMeasuresConstraint::validate($exercise->movement, $input->reps, $input->weightInKilograms, $input->durationInSeconds, $input->distanceInMetres, $violations);
        // A set added to a finished workout was done already: it comes ticked.
        $violations = WorkoutSetWeightPresentConstraint::validate($exercise->movement, $input->weightInKilograms, false === $workout->isInProgress(), $violations);
        $violations = WorkoutSetTypeUsableConstraint::validate($input->setTypeId, $setType, null, $violations);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
