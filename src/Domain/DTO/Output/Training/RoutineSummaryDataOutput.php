<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/** A routine as its list shows it: its name, and how many movements it holds. */
final class RoutineSummaryDataOutput
{
    public int $id;

    public string $name;

    /** A movement that comes twice counts twice. */
    public int $movementCount = 0;
}
