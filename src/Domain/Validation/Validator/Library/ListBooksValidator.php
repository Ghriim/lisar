<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\ListBooksDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * The search's shape. No rule beyond it yet: the next one lands here, as a Constraint.
 *
 * @extends AbstractBaseValidator<ListBooksDataInput>
 */
final readonly class ListBooksValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'list_books_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ListBooksDataInput $input): void
    {
        $violations = $this->getViolations($input);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
