<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateReadingPositionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\CurrentPositionInEditionConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `UpdateReadingPositionUseCase` checks before it acts: that the reading is the caller's,
 * « En cours », and that the page is in the book.
 *
 * @extends AbstractBaseValidator<UpdateReadingPositionDataInput>
 */
final readonly class UpdateReadingPositionValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'update_reading_page_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ReadingDataModel $reading, UpdateReadingPositionDataInput $input): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $reading->userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);
        $violations = ReadingInStatusConstraint::validate($reading, [ReadingStatusRegistry::READING], $violations);
        $violations = CurrentPositionInEditionConstraint::validate($input->currentPosition, $reading->edition, $violations);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
