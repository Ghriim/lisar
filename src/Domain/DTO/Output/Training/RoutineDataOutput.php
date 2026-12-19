<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/** A routine, whole: its blocks in order, their movements, their prescribed sets. */
final class RoutineDataOutput
{
    public int $id;

    public string $name;

    /** @var list<RoutineBlockDataOutput> */
    public array $blocks = [];
}
