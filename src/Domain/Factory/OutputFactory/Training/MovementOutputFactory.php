<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\EquipmentDataModel;
use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\DataModel\Training\MuscleDataModel;
use App\Domain\DTO\Output\Training\MovementDataOutput;

use function strcasecmp;
use function usort;

final readonly class MovementOutputFactory
{
    public function __construct(
        private MuscleOutputFactory $muscleOutputFactory,
        private EquipmentOutputFactory $equipmentOutputFactory,
    ) {
    }

    /**
     * @param list<MovementDataModel> $movements
     *
     * @return list<MovementDataOutput>
     */
    public function buildMany(array $movements): array
    {
        $outputs = [];
        foreach ($movements as $movement) {
            $outputs[] = $this->buildOne($movement);
        }

        return $outputs;
    }

    public function buildOne(MovementDataModel $movement): MovementDataOutput
    {
        $output = new MovementDataOutput();
        $output->id = (int) $movement->id;
        $output->name = $movement->name;
        $output->description = $movement->description;
        $output->videoUrl = $movement->videoUrl;
        $output->movementFamilyId = (int) $movement->movementFamily->id;
        $output->movementFamilyName = $movement->movementFamily->name;
        $output->movementFamilyIsActive = $movement->movementFamily->isActive;
        $output->tracksReps = $movement->tracksReps;
        $output->tracksWeight = $movement->tracksWeight;
        $output->tracksDuration = $movement->tracksDuration;
        $output->tracksDistance = $movement->tracksDistance;
        $output->isUnilateral = $movement->isUnilateral;
        $output->primaryStat = $movement->primaryStat;
        $output->secondaryStats = $movement->secondaryStats;
        $output->experienceBase = $movement->experienceBase;
        $output->isActive = $movement->isActive;
        $output->primaryMuscle = $this->muscleOutputFactory->buildOne($movement->primaryMuscle);

        $secondaryMuscles = array_values($movement->secondaryMuscles->toArray());
        usort($secondaryMuscles, static fn (MuscleDataModel $a, MuscleDataModel $b): int => strcasecmp($a->name, $b->name));
        $output->secondaryMuscles = $this->muscleOutputFactory->buildMany($secondaryMuscles);

        $equipments = array_values($movement->equipments->toArray());
        usort($equipments, static fn (EquipmentDataModel $a, EquipmentDataModel $b): int => strcasecmp($a->name, $b->name));
        $output->equipments = $this->equipmentOutputFactory->buildMany($equipments);

        return $output;
    }
}
