<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\MovementFamilyDataModel;
use App\Domain\DTO\Output\Training\MovementFamilyDataOutput;

final readonly class MovementFamilyOutputFactory
{
    /**
     * @param list<MovementFamilyDataModel> $movementFamilies
     *
     * @return list<MovementFamilyDataOutput>
     */
    public function buildMany(array $movementFamilies): array
    {
        $outputs = [];
        foreach ($movementFamilies as $movementFamily) {
            $outputs[] = $this->buildOne($movementFamily);
        }

        return $outputs;
    }

    public function buildOne(MovementFamilyDataModel $movementFamily): MovementFamilyDataOutput
    {
        $output = new MovementFamilyDataOutput();
        $output->id = (int) $movementFamily->id;
        $output->name = $movementFamily->name;
        $output->isActive = $movementFamily->isActive;

        return $output;
    }
}
