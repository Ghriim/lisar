<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\RoutineDataModel;
use App\Domain\DTO\Output\Training\RoutineSummaryDataOutput;

final readonly class RoutineSummaryOutputFactory
{
    /**
     * @param list<RoutineDataModel> $routines
     *
     * @return list<RoutineSummaryDataOutput>
     */
    public function buildMany(array $routines): array
    {
        $outputs = [];
        foreach ($routines as $routine) {
            $outputs[] = $this->buildOne($routine);
        }

        return $outputs;
    }

    public function buildOne(RoutineDataModel $routine): RoutineSummaryDataOutput
    {
        $output = new RoutineSummaryDataOutput();
        $output->id = (int) $routine->id;
        $output->name = $routine->name;
        $output->movementCount = $this->countExercises($routine);

        return $output;
    }

    /** How many movements it holds, a movement that comes twice counting twice. */
    private function countExercises(RoutineDataModel $routine): int
    {
        $count = 0;
        foreach ($routine->blocks as $block) {
            $count += $block->exercises->count();
        }

        return $count;
    }
}
