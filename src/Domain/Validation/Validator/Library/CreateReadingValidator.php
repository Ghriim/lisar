<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * @extends AbstractBaseValidator<CreateReadingDataInput>
 */
final readonly class CreateReadingValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'create_reading_invalid';

    /**
     * @param BookDataModel|null    $book        the book the caller asked for, already loaded
     * @param ReadingDataModel|null $openReading the caller's open reading of that book, if any
     *
     * @throws ValidationException
     */
    public function validate(
        UserDataModel $currentUser,
        CreateReadingDataInput $input,
        ?BookDataModel $book,
        ?ReadingDataModel $openReading,
    ): void {
        $violations = $this->getViolations($input);
        // A book id refused by its shape names no book: saying it is unknown too would say it twice.
        if (false === isset($violations['bookId'])) {
            $violations = BookExistsConstraint::validate($book, $violations);
            $violations = BookNotInLibraryConstraint::validate($openReading, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
