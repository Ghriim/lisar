<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Todo;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\Output\Category\CategoryDataOutput;
use Symfony\Component\ObjectMapper\Attribute\Map;

final class TaskDataOutput
{
    public int $id;

    public string $title;

    public ?string $description = null;

    /** A calendar day, "YYYY-MM-DD", with no time of day. */
    #[Map(transform: [DateDataTransformer::class, 'dateToDayString'])]
    public ?string $dueDate = null;

    /** One of TaskStateRegistry. Derived, never stored. */
    #[Map(if: false)]
    public string $state;

    /** What it earns once done, by its priority — a subtask as much as a task. */
    #[Map(if: false)]
    public int $experience;

    /** One of TaskPriorityRegistry: always one. */
    public string $priority;

    /** A root task only; it stays favourite once done. */
    public bool $isFavorite = false;

    /** The TODO it sits in — a subtask, in its parent's. */
    #[Map(if: false)]
    public int $todoId;

    #[Map(if: false)]
    public ?CategoryDataOutput $category = null;

    /**
     * Always empty on a subtask — there is only ever one level.
     *
     * @var list<TaskDataOutput>
     */
    #[Map(if: false)]
    public array $subtasks = [];

    // Assigned by the OutputFactory, not mapped: a dotted source cannot walk through a null
    // parent, and a root task has none.
    #[Map(if: false)]
    public ?int $parentId = null;

    #[Map(transform: [DateDataTransformer::class, 'dateToString'])]
    public ?string $completedAt = null;

    #[Map(transform: [DateDataTransformer::class, 'dateToString'])]
    public ?string $createdAt = null;

    #[Map(transform: [DateDataTransformer::class, 'dateToString'])]
    public ?string $updatedAt = null;
}
