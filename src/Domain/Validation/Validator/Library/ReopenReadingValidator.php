<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;

/**
 * What `ReopenReadingUseCase` checks before it acts: that the reading is the caller's and, ended,
 * that no other reading of the book is open — a book is read one time at once. An open one is left
 * as it is.
 */
final readonly class ReopenReadingValidator
{
    public const string ERROR_CODE = 'reopen_reading_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ReadingDataModel $reading): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $reading->userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = [];
        if (true === in_array($reading->status, ReadingStatusRegistry::ENDED, true)) {
            $violations = NoOtherOpenReadingConstraint::validate($reading->userBook, $reading, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
