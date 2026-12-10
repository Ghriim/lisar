<?php

declare(strict_types=1);

namespace App\Domain\DTO\Event\Habits;

use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\Event\EventInterface;

/** A habit's day was written for the first time — kept, by hand or by its tracker, or not. */
final readonly class HabitEntryCreatedEvent implements EventInterface
{
    public function __construct(
        public HabitEntryDataModel $entry,
    ) {
    }
}
