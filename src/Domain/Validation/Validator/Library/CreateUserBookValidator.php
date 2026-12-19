<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateUserBookDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `CreateUserBookUseCase` checks before it acts: a book of the catalogue, not in the caller's
 * library yet, one of its editions, and an open status.
 *
 * @extends AbstractBaseValidator<CreateUserBookDataInput>
 */
final readonly class CreateUserBookValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'create_user_book_invalid';

    /**
     * @param BookDataModel|null     $book     the book the caller asked for, already loaded
     * @param EditionDataModel|null  $edition  the edition the caller asked for, already loaded
     * @param UserBookDataModel|null $userBook the caller's library book for that book, if any
     *
     * @throws ValidationException
     */
    public function validate(
        UserDataModel $currentUser,
        CreateUserBookDataInput $input,
        ?BookDataModel $book,
        ?EditionDataModel $edition,
        ?UserBookDataModel $userBook,
    ): void {
        $violations = $this->getViolations($input);
        // An id refused by its shape names nothing: saying it is unknown too would say it twice.
        if (false === isset($violations['bookId'])) {
            $violations = BookExistsConstraint::validate($book, $violations);
            $violations = BookNotInLibraryConstraint::validate($userBook, $violations);
        }
        if (null !== $book && false === isset($violations['editionId'])) {
            $violations = EditionOfBookConstraint::validate($edition, $book, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
