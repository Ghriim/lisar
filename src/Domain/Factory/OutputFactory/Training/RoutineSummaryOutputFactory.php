<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\RoutineDataModel;
use App\Domain\DTO\Output\Training\RoutineSummaryDataOutput;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

final readonly class RoutineSummaryOutputFactory
{
    public function __construct(private ObjectMapperInterface $mapper)
    {
    }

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
        $output = $this->mapper->map($routine, RoutineSummaryDataOutput::class);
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
