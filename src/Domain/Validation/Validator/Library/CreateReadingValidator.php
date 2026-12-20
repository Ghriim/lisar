<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;

/**
 * What `CreateReadingUseCase` checks before it acts: that the library book is the caller's, and that
 * none of its readings is still open. Nothing else is asked: a new reading is always « En cours ».
 */
final readonly class CreateReadingValidator
{
    public const string ERROR_CODE = 'create_reading_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, UserBookDataModel $userBook): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = NoOtherOpenReadingConstraint::validate($userBook, null);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
