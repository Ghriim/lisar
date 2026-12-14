<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\Gateway\Contract\DayClockContractGateway;

/**
 * Whether a workout can still be corrected. A finished workout can, until the end of the day it
 * was finished — counted where days are counted — and is frozen from the next day on: what it
 * earned stays. A workout in progress is never frozen, however long ago it was started.
 */
final readonly class WorkoutFreeze
{
    public function __construct(private DayClockContractGateway $clock)
    {
    }

    public function isFrozen(WorkoutDataModel $workout): bool
    {
        if (null === $workout->finishedAt) {
            return false;
        }

        return false === $this->clock->isCurrentDay($this->clock->inDisplayZone($workout->finishedAt));
    }
}
