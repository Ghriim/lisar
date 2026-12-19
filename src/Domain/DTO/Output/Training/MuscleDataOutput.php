<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/**
 * A muscle, with the group it sits in. The group's own status travels with it: a muscle is offered
 * to new movements only when both are active, and the back-office has to be able to say why one
 * is not.
 */
final class MuscleDataOutput
{
    public int $id;

    public string $name;

    public bool $isActive;

    public int $muscleGroupId;

    public string $muscleGroupName;

    public bool $muscleGroupIsActive;
}
