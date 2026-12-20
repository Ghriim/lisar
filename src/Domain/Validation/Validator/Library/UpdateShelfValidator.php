<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateShelfDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ShelfNameAvailableConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `UpdateShelfUseCase` checks before it acts: that the shelf is the caller's, and its new name
 * none of their other shelves'.
 *
 * @extends AbstractBaseValidator<UpdateShelfDataInput>
 */
final readonly class UpdateShelfValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'update_shelf_invalid';

    /**
     * @param ShelfDataModel|null $sameName the caller's shelf of that name, if any — this one, possibly
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ShelfDataModel $shelf, UpdateShelfDataInput $input, ?ShelfDataModel $sameName): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $shelf->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);
        if (false === isset($violations['name'])) {
            $violations = ShelfNameAvailableConstraint::validate($sameName, $shelf->id, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
