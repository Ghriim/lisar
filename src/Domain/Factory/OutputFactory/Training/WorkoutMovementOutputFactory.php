<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\Output\Training\WorkoutMovementDataOutput;

/** A movement as a workout or a routine shows it: shared, so both read it the same way. */
final readonly class WorkoutMovementOutputFactory
{
    /**
     * @param list<MovementDataModel> $movements
     *
     * @return list<WorkoutMovementDataOutput>
     */
    public function buildMany(array $movements): array
    {
        $outputs = [];
        foreach ($movements as $movement) {
            $outputs[] = $this->buildOne($movement);
        }

        return $outputs;
    }

    public function buildOne(MovementDataModel $movement): WorkoutMovementDataOutput
    {
        $output = new WorkoutMovementDataOutput();
        $output->id = (int) $movement->id;
        $output->name = $movement->name;
        $output->tracksReps = $movement->tracksReps;
        $output->tracksWeight = $movement->tracksWeight;
        $output->tracksDuration = $movement->tracksDuration;
        $output->tracksDistance = $movement->tracksDistance;
        $output->isUnilateral = $movement->isUnilateral;
        $output->isActive = $movement->isActive;

        return $output;
    }
}
