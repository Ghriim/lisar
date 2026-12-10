<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Todo;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\Planning\TaskPlanningEntryDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Registry\Todo\TaskPriorityRegistry;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One thing to do. A subtask is the very same shape with a parent set: it carries its own due
 * date, priority and category, and cannot have subtasks of its own.
 */
#[ORM\Table(name: 'task')]
// One task per date of a planning entry: what makes creating them safe to run twice.
#[ORM\UniqueConstraint(name: 'task_planning_entry_date', columns: ['planning_entry_id', 'planned_date'])]
#[ORM\Entity]
class TaskDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: UserDataModel::class)]
    #[ORM\JoinColumn(name: 'owner_id', nullable: false, onDelete: 'CASCADE')]
    public UserDataModel $owner;

    // The list it sits in. A subtask is always in its parent's. Deleting a TODO deletes its tasks.
    #[ORM\ManyToOne(targetEntity: TodoDataModel::class)]
    #[ORM\JoinColumn(name: 'todo_id', nullable: false, onDelete: 'CASCADE')]
    public TodoDataModel $todo;

    #[ORM\Column(length: 255)]
    public string $title;

    // A root task only. It stays favourite once done; the dashboard simply stops showing it.
    #[ORM\Column(options: ['default' => false])]
    public bool $isFavorite = false;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $description = null;

    // A calendar day, with no time of day: "do it on" is the scheduling component's business.
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $dueDate = null;

    /** One of TaskPriorityRegistry: a task always has one, Normale by default. */
    #[ORM\Column(length: 16)]
    public string $priority = TaskPriorityRegistry::DEFAULT;

    // RESTRICT: a category still in use cannot be deleted, and the database is what makes that
    // true even if a use case forgets to ask.
    #[ORM\ManyToOne(targetEntity: CategoryDataModel::class)]
    #[ORM\JoinColumn(name: 'category_id', nullable: true, onDelete: 'RESTRICT')]
    public ?CategoryDataModel $category = null;

    // Set only on a subtask. Deleting a parent deletes its subtasks.
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'subtasks')]
    #[ORM\JoinColumn(name: 'parent_id', nullable: true, onDelete: 'CASCADE')]
    public ?TaskDataModel $parent = null;

    /** @var Collection<int, TaskDataModel> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    public Collection $subtasks;

    // Set on a task made by a planning entry. SET NULL: deleting the entry keeps the tasks
    // already made — what fell stays — and only unhooks them from the planning.
    #[ORM\ManyToOne(targetEntity: TaskPlanningEntryDataModel::class)]
    #[ORM\JoinColumn(name: 'planning_entry_id', nullable: true, onDelete: 'SET NULL')]
    public ?TaskPlanningEntryDataModel $planningEntry = null;

    // The date of the entry the task was made for. Kept apart from the due date, which the
    // person may move: the planning still knows which date the task answers.
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $plannedDate = null;

    // The single source of truth for "done": a task is done when it was closed, by hand.
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $completedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->subtasks = new ArrayCollection();
    }

    public function isDone(): bool
    {
        return null !== $this->completedAt;
    }

    public function isSubtask(): bool
    {
        return null !== $this->parent;
    }

    /** @return list<TaskDataModel> */
    public function getOpenSubtasks(): array
    {
        $open = [];
        foreach ($this->subtasks as $subtask) {
            if (false === $subtask->isDone()) {
                $open[] = $subtask;
            }
        }

        return $open;
    }
}
