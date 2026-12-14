<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\DataModelFactory\Training;

use App\Domain\DTO\DataModel\Training\RoutineBlockDataModel;
use App\Domain\DTO\DataModel\Training\RoutineDataModel;
use App\Domain\DTO\DataModel\Training\RoutineExerciseDataModel;
use App\Domain\DTO\DataModel\Training\RoutineSetDataModel;
use App\Domain\Evaluator\Training\NextPositionEvaluator;
use App\Domain\Factory\DataModelFactory\Training\RoutineDataModelFactory;
use App\Tests\CurrentUserTrait;
use App\Tests\RoutineTreeTrait;
use PHPUnit\Framework\TestCase;

final class RoutineDataModelFactoryTest extends TestCase
{
    use CurrentUserTrait;
    use RoutineTreeTrait;

    private RoutineDataModelFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = new RoutineDataModelFactory(new NextPositionEvaluator());
    }

    public function testItCopiesEverythingInOrder(): void
    {
        $source = $this->routineOf($this->currentUser(1));
        // Positions with gaps, in the order the database hands the collections back: the copy
        // keeps that order.
        $first = $this->routineBlockIn($source, position: 1, id: 1);
        $second = $this->routineBlockIn($source, position: 5, id: 2);
        $bench = $this->routineExerciseIn($first, $this->barbellMovement());
        $bench->note = 'Prise serrée';
        $bench->restInSeconds = 150;
        $this->routineSetIn($bench, position: 0, reps: 5, percentage: 80.0);
        $this->routineSetIn($bench, position: 3, reps: 3, percentage: 85.0);
        $this->routineExerciseIn($second, $this->barbellMovement(4), position: 0);
        $this->routineExerciseIn($second, $this->bodyweightMovement(), position: 2);

        $owner = $this->currentUser(7);
        $copy = $this->factory->buildCopy($source, $owner);

        self::assertSame($owner, $copy->owner);
        self::assertSame('Copie de Push', $copy->name);
        self::assertSame([[1], [4, 2]], $this->layout($copy));

        $copiedBench = $copy->blocks->getValues()[0]->exercises->getValues()[0];
        self::assertSame('Prise serrée', $copiedBench->note);
        self::assertSame(150, $copiedBench->restInSeconds);
        self::assertSame(
            [[5, 80.0], [3, 85.0]],
            array_map(static fn (RoutineSetDataModel $set) => [$set->reps, $set->percentageOfOneRepMax], $copiedBench->sets->getValues()),
        );
        // New rows, hung under the copy: nothing of the source is moved.
        self::assertNull($copiedBench->id);
        self::assertSame($copy, $copiedBench->block->routine);
        self::assertCount(2, $source->blocks);
    }

    public function testANameThatWouldRunPastItsLengthIsCut(): void
    {
        $source = $this->routineOf($this->currentUser(1));
        $source->name = str_repeat('é', RoutineDataModelFactory::NAME_MAX_LENGTH);

        $copy = $this->factory->buildCopy($source, $this->currentUser(1));

        self::assertSame(RoutineDataModelFactory::NAME_MAX_LENGTH, mb_strlen($copy->name));
        self::assertStringStartsWith('Copie de éé', $copy->name);
    }

    public function testAnEmptyRoutineGivesAnEmptyCopy(): void
    {
        $copy = $this->factory->buildCopy($this->routineOf($this->currentUser(1)), $this->currentUser(1));

        self::assertTrue($copy->blocks->isEmpty());
    }

    /** @return list<list<int|null>> each block's movement ids, in order */
    private function layout(RoutineDataModel $routine): array
    {
        return array_map(
            fn (RoutineBlockDataModel $block) => array_map(static fn (RoutineExerciseDataModel $exercise) => $exercise->movement->id, $block->exercises->getValues()),
            $routine->blocks->getValues(),
        );
    }
}
