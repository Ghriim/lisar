<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\DataModel\Training\RoutineDataModel;

use function in_array;

/**
 * Reads a routine's tree: the movements it holds. The order is the database's (`#[ORM\OrderBy]` on
 * each collection).
 */
final readonly class RoutineTree
{
    /**
     * The movements the routine holds, each once, in the order they come.
     *
     * @return list<MovementDataModel>
     */
    public function movements(RoutineDataModel $routine): array
    {
        $movements = [];
        foreach ($routine->blocks as $block) {
            foreach ($block->exercises as $exercise) {
                if (false === in_array($exercise->movement, $movements, true)) {
                    $movements[] = $exercise->movement;
                }
            }
        }

        return $movements;
    }
}
