<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\MuscleGroupDataModel;
use App\Domain\DTO\Output\Training\MuscleGroupDataOutput;

final readonly class MuscleGroupOutputFactory
{
    /**
     * @param list<MuscleGroupDataModel> $muscleGroups
     *
     * @return list<MuscleGroupDataOutput>
     */
    public function buildMany(array $muscleGroups): array
    {
        $outputs = [];
        foreach ($muscleGroups as $muscleGroup) {
            $outputs[] = $this->buildOne($muscleGroup);
        }

        return $outputs;
    }

    public function buildOne(MuscleGroupDataModel $muscleGroup): MuscleGroupDataOutput
    {
        $output = new MuscleGroupDataOutput();
        $output->id = (int) $muscleGroup->id;
        $output->name = $muscleGroup->name;
        $output->isActive = $muscleGroup->isActive;

        return $output;
    }
}
