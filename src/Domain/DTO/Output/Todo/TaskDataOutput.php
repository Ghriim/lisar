<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Todo;

use App\Domain\DTO\Output\Category\CategoryDataOutput;

final class TaskDataOutput
{
    public int $id;

    public string $title;

    public ?string $description = null;

    /** A calendar day, "YYYY-MM-DD", with no time of day. */
    public ?string $dueDate = null;

    /** One of TaskStateRegistry. Derived, never stored. */
    public string $state;

    /** What it earns once done, by its priority — a subtask as much as a task. */
    public int $experience;

    /** One of TaskPriorityRegistry: always one. */
    public string $priority;

    /** A root task only; it stays favourite once done. */
    public bool $isFavorite = false;

    /** The TODO it sits in — a subtask, in its parent's. */
    public int $todoId;

    public ?CategoryDataOutput $category = null;

    /**
     * Always empty on a subtask — there is only ever one level.
     *
     * @var list<TaskDataOutput>
     */
    public array $subtasks = [];

    public ?int $parentId = null;

    public ?string $completedAt = null;

    public ?string $createdAt = null;

    public ?string $updatedAt = null;
}
