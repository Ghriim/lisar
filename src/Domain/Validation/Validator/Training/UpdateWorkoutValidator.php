<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Training\UpdateWorkoutDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;
use DateTimeImmutable;

/**
 * The shape rules only: a workout's name, note and feeling depend on nothing else.
 *
 * @extends AbstractBaseValidator<UpdateWorkoutDataInput>
 */
final readonly class UpdateWorkoutValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'update_workout_invalid';

    /**
     * @param DateTimeImmutable $today today, as DayClockContractGateway::today() reads it
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, WorkoutDataModel $workout, UpdateWorkoutDataInput $input, DateTimeImmutable $today): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $workout->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        // Alone as well: once the workout is frozen, nothing about the request matters.
        $frozen = WorkoutNotFrozenConstraint::validate($workout, $today);
        if ([] !== $frozen) {
            throw new ValidationException(self::ERROR_CODE, $frozen);
        }

        $violations = $this->getViolations($input);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
