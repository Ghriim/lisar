<?php

declare(strict_types=1);

namespace App\Domain\Evaluator\Training;

use App\Domain\DTO\DataModel\Training\RoutineBlockDataModel;
use App\Domain\DTO\DataModel\Training\RoutineExerciseDataModel;
use App\Domain\DTO\DataModel\Training\RoutineSetDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutBlockDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutExerciseDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutSetDataModel;

use function max;

/**
 * The position the next block, movement or set takes among its siblings — in a routine or in a
 * workout alike: after every one already there, gaps and all. The first is 0.
 */
final readonly class NextPositionEvaluator
{
    /**
     * @param iterable<RoutineBlockDataModel|RoutineExerciseDataModel|RoutineSetDataModel|WorkoutBlockDataModel|WorkoutExerciseDataModel|WorkoutSetDataModel> $siblings
     */
    public function evaluate(iterable $siblings): int
    {
        $position = 0;
        foreach ($siblings as $sibling) {
            $position = max($position, $sibling->position + 1);
        }

        return $position;
    }
}
