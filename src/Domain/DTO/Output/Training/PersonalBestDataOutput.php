<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/** A personal best the moment it was beaten: what, by how much, where. */
final class PersonalBestDataOutput
{
    public int $id;

    /** One of PersonalBestKindRegistry's codes; each front end words it. */
    public string $kind;

    /** A number of reps, a distance in metres or a load — or null for a kind without tiers. */
    public ?float $tier = null;

    /** In the kind's unit: kilograms, reps, seconds, metres, seconds per kilometre. */
    public float $value;

    /** Null for a record of a whole workout. */
    public ?int $movementId = null;

    public ?string $movementName = null;

    public int $workoutId;

    /** The set that beat it, or null for a record a whole workout beat. */
    public ?int $setId = null;

    /** When the workout that beat it started. */
    public string $achievedAt;
}
