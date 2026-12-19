<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\MuscleDataModel;
use App\Domain\DTO\Output\Training\MuscleDataOutput;

final readonly class MuscleOutputFactory
{
    /**
     * @param list<MuscleDataModel> $muscles
     *
     * @return list<MuscleDataOutput>
     */
    public function buildMany(array $muscles): array
    {
        $outputs = [];
        foreach ($muscles as $muscle) {
            $outputs[] = $this->buildOne($muscle);
        }

        return $outputs;
    }

    public function buildOne(MuscleDataModel $muscle): MuscleDataOutput
    {
        $output = new MuscleDataOutput();
        $output->id = (int) $muscle->id;
        $output->name = $muscle->name;
        $output->isActive = $muscle->isActive;
        $output->muscleGroupId = (int) $muscle->muscleGroup->id;
        $output->muscleGroupName = $muscle->muscleGroup->name;
        $output->muscleGroupIsActive = $muscle->muscleGroup->isActive;

        return $output;
    }
}
