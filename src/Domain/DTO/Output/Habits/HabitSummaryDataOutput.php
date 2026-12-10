<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Habits;

use App\Domain\DTO\Output\Category\CategoryDataOutput;

/** One kept habit, named only: what a list to choose from needs, nothing of its days. */
final class HabitSummaryDataOutput
{
    /** The catalogue habit's id. */
    public int $habitId;

    public string $name;

    /** A common category, or null; set by the back-office on the catalogue habit. */
    public ?CategoryDataOutput $category = null;
}
