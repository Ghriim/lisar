<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/** One set: the measures its movement tracks, null for the others. */
final class WorkoutSetDataOutput
{
    public int $id;

    /** Always there: an ordinary working set carries the default type. */
    public SetTypeDataOutput $setType;

    public ?int $reps = null;

    public ?float $weightInKilograms = null;

    public ?int $durationInSeconds = null;

    public ?int $distanceInMetres = null;

    public ?float $rpe = null;

    /** Ticked as done. Always true in a finished workout. */
    public bool $isComplete = false;

    /**
     * The personal bests this set beat and still holds the moment of.
     *
     * @var list<PersonalBestDataOutput>
     */
    public array $personalBests = [];
}
