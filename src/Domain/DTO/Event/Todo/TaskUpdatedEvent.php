<?php

declare(strict_types=1);

namespace App\Domain\DTO\Event\Todo;

use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\Event\EventInterface;

/** A task was written to — done, reopened, or only edited. */
final readonly class TaskUpdatedEvent implements EventInterface
{
    public function __construct(
        public TaskDataModel $task,
        /** Whether this write is the one marking it done: it earns its experience. */
        public bool $completes,
        /** Whether this write is the one reopening it: what it earned goes back. */
        public bool $reopens,
    ) {
    }
}
