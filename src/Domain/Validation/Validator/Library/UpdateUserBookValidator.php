<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateUserBookDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `UpdateUserBookUseCase` checks before it acts: that the library book is the caller's, the
 * rating from 1 to 10, the review not a novel.
 *
 * @extends AbstractBaseValidator<UpdateUserBookDataInput>
 */
final readonly class UpdateUserBookValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'update_user_book_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, UserBookDataModel $userBook, UpdateUserBookDataInput $input): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
