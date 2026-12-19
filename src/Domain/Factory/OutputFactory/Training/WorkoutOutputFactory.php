<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\Training\WorkoutBlockDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutExerciseDataModel;
use App\Domain\DTO\Output\Training\WorkoutBlockDataOutput;
use App\Domain\DTO\Output\Training\WorkoutDataOutput;
use App\Domain\DTO\Output\Training\WorkoutExerciseDataOutput;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;

/**
 * A workout, whole: blocks, exercises and sets each by position, then by id.
 */
final readonly class WorkoutOutputFactory
{
    public function __construct(
        private WorkoutSetOutputFactory $workoutSetOutputFactory,
        private WorkoutMovementOutputFactory $workoutMovementOutputFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    public function buildOne(WorkoutDataModel $workout): WorkoutDataOutput
    {
        $output = new WorkoutDataOutput();
        $output->id = (int) $workout->id;
        $output->name = $workout->name;
        $output->note = $workout->note;
        $output->feeling = $workout->feeling;
        $output->startedAt = DateDataTransformer::dateToString($workout->startedAt);
        $output->finishedAt = DateDataTransformer::dateToString($workout->finishedAt);
        $output->isInProgress = $workout->isInProgress();
        // The rule the edits are refused by, asked here so the sheet shows what they would get.
        $output->isFrozen = [] !== WorkoutNotFrozenConstraint::validate($workout, $this->clock->today());
        // Its id is on the workout's row: reading it loads nothing.
        $output->routineId = $workout->routine?->id;

        foreach ($workout->blocks as $block) {
            $output->blocks[] = $this->buildBlock($block);
        }

        return $output;
    }

    private function buildBlock(WorkoutBlockDataModel $block): WorkoutBlockDataOutput
    {
        $output = new WorkoutBlockDataOutput();
        $output->id = (int) $block->id;

        foreach ($block->exercises as $exercise) {
            $output->exercises[] = $this->buildExercise($exercise);
        }

        return $output;
    }

    private function buildExercise(WorkoutExerciseDataModel $exercise): WorkoutExerciseDataOutput
    {
        $output = new WorkoutExerciseDataOutput();
        $output->id = (int) $exercise->id;
        $output->movement = $this->workoutMovementOutputFactory->buildOne($exercise->movement);
        $output->note = $exercise->note;
        $output->restInSeconds = $exercise->restInSeconds;
        $output->sets = $this->workoutSetOutputFactory->buildMany($exercise->sets->getValues());

        return $output;
    }
}
