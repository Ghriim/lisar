<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Todo;

use App\Domain\DTO\DataModel\User\UserDataModel;

/**
 * What `ListOverviewTasksUseCase` checks before it acts. Nothing yet: the next rule lands here, as
 * a Constraint.
 */
final readonly class ListOverviewTasksValidator
{
    public function validate(UserDataModel $currentUser): void
    {
    }
}
