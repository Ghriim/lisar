<?php

declare(strict_types=1);

namespace App\Domain\DTO\Event\Habits;

use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\Event\EventInterface;

/** A habit's day was written to again — kept, unkept, or only stamped anew. */
final readonly class HabitEntryUpdatedEvent implements EventInterface
{
    public function __construct(
        public HabitEntryDataModel $entry,
        /** Whether this write is the one keeping the day: it earns its experience. */
        public bool $keeps,
        /** Whether this write is the one unkeeping it: what it earned goes back. */
        public bool $unkeeps,
    ) {
    }
}
