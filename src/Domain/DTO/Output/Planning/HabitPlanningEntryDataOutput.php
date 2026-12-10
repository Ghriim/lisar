<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Planning;

use App\Domain\DTO\Output\Category\CategoryDataOutput;

/** The days a subscribed habit counts, on a rule of dates. */
final class HabitPlanningEntryDataOutput
{
    public int $id;

    /** The catalogue habit's id. */
    public int $habitId;

    public string $habitName;

    /** The habit's category's icon, one of CategoryIconRegistry's codes; null without a category. */
    public ?string $habitIcon = null;

    /** The habit's category, or null; the week groups a day's habits by it. */
    public ?CategoryDataOutput $habitCategory = null;

    /** manual | tracker — only a manual habit is ticked by hand from the week. */
    public string $habitSourceKind;

    public PlanningScheduleDataOutput $schedule;
}
