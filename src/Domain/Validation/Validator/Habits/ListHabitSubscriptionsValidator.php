<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Habits;

use App\Domain\DTO\DataModel\User\UserDataModel;

/**
 * What `ListHabitSubscriptionsUseCase` checks before it acts. Nothing yet: the next rule lands here, as a
 * Constraint.
 */
final readonly class ListHabitSubscriptionsValidator
{
    public function validate(UserDataModel $currentUser): void
    {
    }
}
