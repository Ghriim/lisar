<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateUserBookShelvesDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ShelvesOfOwnerConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `UpdateUserBookShelvesUseCase` checks before it acts: that the library book is the caller's,
 * and every shelf asked for one of theirs.
 *
 * @extends AbstractBaseValidator<UpdateUserBookShelvesDataInput>
 */
final readonly class UpdateUserBookShelvesValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'update_user_book_shelves_invalid';

    /**
     * @param list<ShelfDataModel> $shelves those of the shelves asked for found among the caller's
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, UserBookDataModel $userBook, UpdateUserBookShelvesDataInput $input, array $shelves): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $userBook->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);
        // An id refused by its shape (« shelfIds[0] ») names nothing: saying it is unknown too would say it twice.
        if (true === empty($violations)) {
            $violations = ShelvesOfOwnerConstraint::validate($input->shelfIds, $shelves, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
