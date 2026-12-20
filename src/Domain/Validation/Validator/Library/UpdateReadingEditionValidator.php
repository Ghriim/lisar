<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateReadingEditionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\EditionFitsReadingConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `UpdateReadingEditionUseCase` checks before it acts: that the reading is the caller's and
 * open — an ended one keeps the edition it earned by —, the edition one of the book's, reaching as
 * far as the reading stands when « En cours ».
 *
 * @extends AbstractBaseValidator<UpdateReadingEditionDataInput>
 */
final readonly class UpdateReadingEditionValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'update_reading_edition_invalid';

    /**
     * @param EditionDataModel|null $edition the edition the caller asked for, already loaded
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ReadingDataModel $reading, UpdateReadingEditionDataInput $input, ?EditionDataModel $edition): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $reading->userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);
        $violations = ReadingInStatusConstraint::validate($reading, ReadingStatusRegistry::OPEN, $violations);
        if (false === isset($violations['editionId'])) {
            $violations = EditionOfBookConstraint::validate($edition, $reading->userBook->book, $violations);
        }
        if (false === isset($violations['editionId']) && null !== $edition) {
            $violations = EditionFitsReadingConstraint::validate($edition, $reading, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
