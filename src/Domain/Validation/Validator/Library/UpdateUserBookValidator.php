<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateUserBookDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\EditionFitsReadingsConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `UpdateUserBookUseCase` checks before it acts: that the library book is the caller's, the
 * edition one of the book's — reaching as far as its reading « En cours » — the rating from 1 to 10.
 *
 * @extends AbstractBaseValidator<UpdateUserBookDataInput>
 */
final readonly class UpdateUserBookValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'update_user_book_invalid';

    /**
     * @param EditionDataModel|null $edition the edition the caller asked for, already loaded
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, UserBookDataModel $userBook, UpdateUserBookDataInput $input, ?EditionDataModel $edition): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);
        if (false === isset($violations['editionId'])) {
            $violations = EditionOfBookConstraint::validate($edition, $userBook->book, $violations);
        }
        if (false === isset($violations['editionId']) && null !== $edition) {
            $violations = EditionFitsReadingsConstraint::validate($edition, $userBook, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
