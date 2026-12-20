<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\Output\Library\ShelfDataOutput;

final readonly class ShelfOutputFactory
{
    /**
     * @param iterable<ShelfDataModel> $shelves
     *
     * @return list<ShelfDataOutput>
     */
    public function buildMany(iterable $shelves): array
    {
        $outputs = [];
        foreach ($shelves as $shelf) {
            $outputs[] = $this->buildOne($shelf);
        }

        return $outputs;
    }

    public function buildOne(ShelfDataModel $shelf): ShelfDataOutput
    {
        $output = new ShelfDataOutput();
        $output->id = (int) $shelf->id;
        $output->name = $shelf->name;

        return $output;
    }
}
