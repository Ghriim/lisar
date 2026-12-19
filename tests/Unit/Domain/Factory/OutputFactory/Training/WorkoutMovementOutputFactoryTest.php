<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\Factory\OutputFactory\Training\WorkoutMovementOutputFactory;
use PHPUnit\Framework\TestCase;

final class WorkoutMovementOutputFactoryTest extends TestCase
{
    private WorkoutMovementOutputFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = new WorkoutMovementOutputFactory();
    }

    public function testItCarriesWhatASetOfTheMovementRecords(): void
    {
        $movement = $this->buildMovement('Lunge');
        $movement->tracksReps = true;
        $movement->tracksWeight = true;
        $movement->isUnilateral = true;

        $output = $this->factory->buildOne($movement);

        self::assertSame(1, $output->id);
        self::assertSame('Lunge', $output->name);
        self::assertTrue($output->tracksReps);
        self::assertTrue($output->tracksWeight);
        self::assertFalse($output->tracksDuration);
        self::assertFalse($output->tracksDistance);
        self::assertTrue($output->isUnilateral);
        self::assertTrue($output->isActive);
    }

    public function testItKeepsARetiredMovement(): void
    {
        $movement = $this->buildMovement('Lunge');
        $movement->isActive = false;

        self::assertFalse($this->factory->buildOne($movement)->isActive);
    }

    public function testItBuildsManyOutputs(): void
    {
        $outputs = $this->factory->buildMany([$this->buildMovement('Squat'), $this->buildMovement('Run', id: 2)]);

        self::assertCount(2, $outputs);
        self::assertSame('Squat', $outputs[0]->name);
        self::assertSame(2, $outputs[1]->id);
    }

    private function buildMovement(string $name, int $id = 1): MovementDataModel
    {
        $movement = new MovementDataModel();
        $movement->id = $id;
        $movement->name = $name;

        return $movement;
    }
}
