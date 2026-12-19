<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;

/**
 * What `ReopenReadingUseCase` checks before it acts: that the reading is the caller's. Any status: an open one is left as it is.
 */
final readonly class ReopenReadingValidator
{
    public const string ERROR_CODE = 'reopen_reading_invalid';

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
