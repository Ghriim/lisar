<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\AbandonReadingDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Constraint\Library\StoppingPositionInEditionConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `AbandonReadingUseCase` checks before it acts: that the reading is the caller's, « À lire » or
 * « En cours » — or « Abandonné » already, its stopping page being corrected: « Lu » is reopened
 * first, « Envie » is had first — and that it
 * stops before the end of its edition.
 *
 * @extends AbstractBaseValidator<AbandonReadingDataInput>
 */
final readonly class AbandonReadingValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'abandon_reading_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ReadingDataModel $reading, AbandonReadingDataInput $input): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $reading->userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);
        $violations = ReadingInStatusConstraint::validate($reading, [...ReadingStatusRegistry::IN_HAND, ReadingStatusRegistry::ABANDONED], $violations);
        $violations = StoppingPositionInEditionConstraint::validate($input->stoppedAtPosition, $reading->edition, $violations);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
