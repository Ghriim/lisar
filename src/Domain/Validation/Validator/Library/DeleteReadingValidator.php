<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;

/**
 * What `DeleteReadingUseCase` checks before it acts: that the reading is the caller's. Any status: deleting takes back what it earned.
 */
final readonly class DeleteReadingValidator
{
    public const string ERROR_CODE = 'delete_reading_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ReadingDataModel $reading): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $reading->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }
    }
}
