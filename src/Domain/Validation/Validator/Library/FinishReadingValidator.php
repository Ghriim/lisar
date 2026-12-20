<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;

/**
 * What `FinishReadingUseCase` checks before it acts: that the reading is the caller's, « À lire » or « En cours » — or « Lu » already, which changes nothing: « Abandonné » is reopened first, « Envie » is had first.
 */
final readonly class FinishReadingValidator
{
    public const string ERROR_CODE = 'finish_reading_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ReadingDataModel $reading): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $reading->userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = ReadingInStatusConstraint::validate($reading, [...ReadingStatusRegistry::IN_HAND, ReadingStatusRegistry::READ]);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
