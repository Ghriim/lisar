<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;

/**
 * What `DeleteShelfUseCase` checks before it acts: that the shelf is the caller's. One holding
 * books is deleted all the same: they only come off it.
 */
final readonly class DeleteShelfValidator
{
    public const string ERROR_CODE = 'delete_shelf_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ShelfDataModel $shelf): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $shelf->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }
    }
}
