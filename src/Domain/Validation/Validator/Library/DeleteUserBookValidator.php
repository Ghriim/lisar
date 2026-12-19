<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;

/**
 * What `DeleteUserBookUseCase` checks before it acts: that the library book is the caller's. Its
 * readings go with it, whatever their status.
 */
final readonly class DeleteUserBookValidator
{
    public const string ERROR_CODE = 'delete_user_book_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, UserBookDataModel $userBook): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }
    }
}
