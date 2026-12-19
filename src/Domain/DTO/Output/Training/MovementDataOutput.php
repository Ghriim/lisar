<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/**
 * A common movement, with what it targets and what it is done with. The family's status travels
 * with it, and so does each muscle's and equipment's: a movement can hold something retired since,
 * and the back-office has to be able to show it.
 */
final class MovementDataOutput
{
    public int $id;

    public string $name;

    public ?string $description = null;

    public ?string $videoUrl = null;

    public int $movementFamilyId;

    public string $movementFamilyName;

    public bool $movementFamilyIsActive;

    public MuscleDataOutput $primaryMuscle;

    /**
     * By name.
     *
     * @var list<MuscleDataOutput>
     */
    public array $secondaryMuscles = [];

    /**
     * By name; empty for a bodyweight movement.
     *
     * @var list<EquipmentDataOutput>
     */
    public array $equipments = [];

    public bool $tracksReps;

    public bool $tracksWeight;

    public bool $tracksDuration;

    public bool $tracksDistance;

    public bool $isUnilateral;

    /** One of strength, endurance, agility. */
    public string $primaryStat;

    /**
     * None, one or two, never the primary one.
     *
     * @var list<string>
     */
    public array $secondaryStats = [];

    /** What a set earns per unit of what it measures, two decimals at most. */
    public float $experienceBase;

    public bool $isActive;
}
