<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateShelfDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Library\ShelfNameAvailableConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `CreateShelfUseCase` checks before it acts: a name, not one of the caller's shelves' already.
 *
 * @extends AbstractBaseValidator<CreateShelfDataInput>
 */
final readonly class CreateShelfValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'create_shelf_invalid';

    /**
     * @param ShelfDataModel|null $sameName the caller's shelf of that name, if any
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, CreateShelfDataInput $input, ?ShelfDataModel $sameName): void
    {
        $violations = $this->getViolations($input);
        if (false === isset($violations['name'])) {
            $violations = ShelfNameAvailableConstraint::validate($sameName, null, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
