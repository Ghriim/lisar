<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/** A finished workout as the history lists it: when, what, how much, and the records it beat. */
final class WorkoutSummaryDataOutput
{
    public int $id;

    public ?string $name = null;

    public ?int $feeling = null;

    public string $startedAt;

    public ?string $finishedAt = null;

    /**
     * The movements done, in workout order, each named once.
     *
     * @var list<string>
     */
    public array $movementNames = [];

    public int $setCount = 0;

    /** Null when no set measures it, as on the bilan. */
    public ?float $volumeInKilograms = null;

    public ?int $durationInSeconds = null;

    public ?int $distanceInMetres = null;

    /** The personal bests it beat, by one of its sets or as a whole. */
    public int $personalBestCount = 0;
}
