<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/** A workout, whole: its blocks in order, their movements, their sets. */
final class WorkoutDataOutput
{
    public int $id;

    /** Null when the person gave none; each front end words its own default. */
    public ?string $name = null;

    public ?string $note = null;

    /** 1 to 5, or null. */
    public ?int $feeling = null;

    public string $startedAt;

    /** Null while it is in progress. */
    public ?string $finishedAt = null;

    public bool $isInProgress;

    /** Finished before today: it can no longer be corrected, only done again or deleted. */
    public bool $isFrozen;

    /** The routine it was started from, while that routine exists; null otherwise. */
    public ?int $routineId = null;

    /** @var list<WorkoutBlockDataOutput> */
    public array $blocks = [];
}
