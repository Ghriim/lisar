<?php

declare(strict_types=1);

namespace App\Domain\Gamification;

use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Todo\TaskPriorityRegistry;

/**
 * What a done task earns, and where: by its priority — 20 low, 30 normal, 50 high — to its
 * category's stat, Volonté when it is filed in none. Only a root task earns: its subtasks only
 * break it down.
 */
final readonly class TaskExperience
{
    private const array AMOUNT_BY_PRIORITY = [
        TaskPriorityRegistry::LOW => 20,
        TaskPriorityRegistry::NORMAL => 30,
        TaskPriorityRegistry::HIGH => 50,
    ];

    /** What the task earns once done, or null for a subtask, which earns nothing. */
    public function amountFor(TaskDataModel $task): ?int
    {
        if (true === $task->isSubtask()) {
            return null;
        }

        return self::AMOUNT_BY_PRIORITY[$task->priority] ?? self::AMOUNT_BY_PRIORITY[TaskPriorityRegistry::DEFAULT];
    }

    public function statFor(TaskDataModel $task): string
    {
        return $task->category->stat ?? StatRegistry::UNFILED;
    }
}
