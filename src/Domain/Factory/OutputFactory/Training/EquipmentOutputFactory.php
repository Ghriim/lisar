<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\EquipmentDataModel;
use App\Domain\DTO\Output\Training\EquipmentDataOutput;

final readonly class EquipmentOutputFactory
{
    /**
     * @param list<EquipmentDataModel> $equipments
     *
     * @return list<EquipmentDataOutput>
     */
    public function buildMany(array $equipments): array
    {
        $outputs = [];
        foreach ($equipments as $equipment) {
            $outputs[] = $this->buildOne($equipment);
        }

        return $outputs;
    }

    public function buildOne(EquipmentDataModel $equipment): EquipmentDataOutput
    {
        $output = new EquipmentDataOutput();
        $output->id = (int) $equipment->id;
        $output->name = $equipment->name;
        $output->hasWeight = $equipment->hasWeight;
        $output->hasDistance = $equipment->hasDistance;
        $output->isActive = $equipment->isActive;

        return $output;
    }
}
