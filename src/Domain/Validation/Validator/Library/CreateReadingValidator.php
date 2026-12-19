<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `CreateReadingUseCase` checks before it acts: that the library book is the caller's, that
 * none of its readings is still open, and an open status.
 *
 * @extends AbstractBaseValidator<CreateReadingDataInput>
 */
final readonly class CreateReadingValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'create_reading_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, UserBookDataModel $userBook, CreateReadingDataInput $input): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);
        $violations = NoOtherOpenReadingConstraint::validate($userBook, null, $violations);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
