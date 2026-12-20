<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;

/**
 * What `ListShelvesUseCase` checks before it acts. Nothing yet: the next rule lands here, as a
 * Constraint.
 */
final readonly class ListShelvesValidator
{
    public function validate(UserDataModel $currentUser): void
    {
    }
}
