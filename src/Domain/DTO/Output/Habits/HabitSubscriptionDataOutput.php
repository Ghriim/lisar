<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Habits;

use App\Domain\DTO\Output\Category\CategoryDataOutput;
use App\Domain\DTO\Output\Planning\PlanningScheduleDataOutput;

/**
 * One catalogue habit in the subscribe window: what it is, whether the person keeps it, and if so
 * the days it counts.
 */
final class HabitSubscriptionDataOutput
{
    public int $habitId;

    public string $name;

    /** manual | tracker. */
    public string $sourceKind;

    /** The tracker that keeps it, or null for a manual habit. */
    public ?string $trackerKind = null;

    /** The mark that tracker must cross, or null for a manual habit. */
    public ?int $trackerThreshold = null;

    /** A common category, or null; set by the back-office on the catalogue habit. */
    public ?CategoryDataOutput $category = null;

    public bool $isSubscribed;

    /**
     * The schedule of each of its planning entries, for display; empty when it is not kept.
     *
     * @var list<PlanningScheduleDataOutput>
     */
    public array $schedules = [];
}
