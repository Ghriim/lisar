<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\DataModel\Training\SetTypeDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutBlockDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutExerciseDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutSetDataModel;
use App\Domain\Factory\OutputFactory\Training\PersonalBestOutputFactory;
use App\Domain\Factory\OutputFactory\Training\SetTypeOutputFactory;
use App\Domain\Factory\OutputFactory\Training\WorkoutSetOutputFactory;
use App\Domain\Training\PossiblePersonalBests;
use App\Domain\Training\WorkoutFreeze;
use App\Infrastructure\Clock\DayClock;
use DateTimeImmutable;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\ObjectMapper\ObjectMapper;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;

/** Builds workouts by hand for the workout output factories' tests. */
trait WorkoutOutputFactoriesTestTrait
{
    private function mapper(): ObjectMapperInterface
    {
        return new ObjectMapper(propertyAccessor: PropertyAccess::createPropertyAccessor());
    }

    /** Today is 2026-09-30, in Paris: a workout finished that day can still be corrected. */
    private function freeze(): WorkoutFreeze
    {
        return new WorkoutFreeze(new DayClock(new MockClock(new DateTimeImmutable('2026-09-30T20:00:00+00:00')), 'Europe/Paris'));
    }

    private function setFactory(): WorkoutSetOutputFactory
    {
        return new WorkoutSetOutputFactory($this->mapper(), new SetTypeOutputFactory($this->mapper()), new PersonalBestOutputFactory($this->mapper(), new PossiblePersonalBests()));
    }

    private function workout(int $id = 1): WorkoutDataModel
    {
        $workout = new WorkoutDataModel();
        $workout->id = $id;
        $workout->startedAt = new DateTimeImmutable('2026-09-30T16:00:00+00:00');

        return $workout;
    }

    private function block(WorkoutDataModel $workout, int $id, int $position): WorkoutBlockDataModel
    {
        $block = new WorkoutBlockDataModel();
        $block->id = $id;
        $block->position = $position;
        $block->workout = $workout;
        $workout->blocks->add($block);

        return $block;
    }

    private function exercise(WorkoutBlockDataModel $block, int $id, int $position, MovementDataModel $movement): WorkoutExerciseDataModel
    {
        $exercise = new WorkoutExerciseDataModel();
        $exercise->id = $id;
        $exercise->position = $position;
        $exercise->movement = $movement;
        $exercise->block = $block;
        $block->exercises->add($exercise);

        return $exercise;
    }

    private function set(WorkoutExerciseDataModel $exercise, int $id, int $position, int $reps): WorkoutSetDataModel
    {
        $set = new WorkoutSetDataModel();
        $set->id = $id;
        $set->position = $position;
        $set->reps = $reps;
        $set->setType = $this->workingSetType();
        $set->exercise = $exercise;
        $exercise->sets->add($set);

        return $set;
    }

    private function movement(int $id, string $name): MovementDataModel
    {
        $movement = new MovementDataModel();
        $movement->id = $id;
        $movement->name = $name;
        $movement->tracksReps = true;

        return $movement;
    }

    private function workingSetType(): SetTypeDataModel
    {
        $setType = new SetTypeDataModel();
        $setType->id = 1;
        $setType->name = 'Travail';
        $setType->colour = 'blue';
        $setType->isDefaultType = true;

        return $setType;
    }
}
