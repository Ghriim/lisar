<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Habits;

use App\Domain\DTO\Output\Category\CategoryDataOutput;
use App\Domain\DTO\Output\Planning\PlanningScheduleDataOutput;

/**
 * One catalogue habit, on the catalogue page and in the kept habits' window: what it is, whether
 * the person keeps it, and if so the days it counts and its line — its week, its run, today.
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

    /** The stat it feeds, one of StatRegistry::ALL: its category's, Volonté without one. */
    public string $stat;

    public bool $isSubscribed;

    /**
     * The schedule of each of its planning entries, for display; empty when it is not kept.
     *
     * @var list<PlanningScheduleDataOutput>
     */
    public array $schedules = [];

    /** A kept habit's line, as the dashboard draws it: its last seven days, its run, today; null when it is not kept. */
    public ?HabitDataOutput $kept = null;
}
