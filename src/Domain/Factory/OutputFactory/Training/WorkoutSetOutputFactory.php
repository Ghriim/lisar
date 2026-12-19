<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\WorkoutSetDataModel;
use App\Domain\DTO\Output\Training\WorkoutSetDataOutput;

final readonly class WorkoutSetOutputFactory
{
    public function __construct(
        private SetTypeOutputFactory $setTypeOutputFactory,
        private PersonalBestOutputFactory $personalBestOutputFactory,
    ) {
    }

    /**
     * @param iterable<WorkoutSetDataModel> $sets
     *
     * @return list<WorkoutSetDataOutput>
     */
    public function buildMany(iterable $sets): array
    {
        $outputs = [];
        foreach ($sets as $set) {
            $outputs[] = $this->buildOne($set);
        }

        return $outputs;
    }

    public function buildOne(WorkoutSetDataModel $set): WorkoutSetDataOutput
    {
        $output = new WorkoutSetDataOutput();
        $output->id = (int) $set->id;
        $output->setType = $this->setTypeOutputFactory->buildOne($set->setType);
        $output->reps = $set->reps;
        $output->weightInKilograms = $set->weightInKilograms;
        $output->durationInSeconds = $set->durationInSeconds;
        $output->distanceInMetres = $set->distanceInMetres;
        $output->rpe = $set->rpe;
        $output->isComplete = $set->isComplete;
        $output->personalBests = $this->personalBestOutputFactory->buildMany($set->personalBests);

        return $output;
    }
}
