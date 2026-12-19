<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\SetTypeDataModel;
use App\Domain\DTO\Output\Training\SetTypeDataOutput;

final readonly class SetTypeOutputFactory
{
    /**
     * @param list<SetTypeDataModel> $setTypes
     *
     * @return list<SetTypeDataOutput>
     */
    public function buildMany(array $setTypes): array
    {
        $outputs = [];
        foreach ($setTypes as $setType) {
            $outputs[] = $this->buildOne($setType);
        }

        return $outputs;
    }

    public function buildOne(SetTypeDataModel $setType): SetTypeDataOutput
    {
        $output = new SetTypeDataOutput();
        $output->id = (int) $setType->id;
        $output->name = $setType->name;
        $output->colour = $setType->colour;
        $output->isActive = $setType->isActive;
        $output->isDefaultType = $setType->isDefaultType;

        return $output;
    }
}
