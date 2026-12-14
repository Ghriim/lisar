<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Todo;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\Output\Todo\TaskDataOutput;
use App\Domain\Factory\OutputFactory\Category\CategoryOutputFactory;
use App\Domain\Gamification\XpEvaluator\TaskXpEvaluator;
use App\Domain\Registry\Todo\TaskStateRegistry;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

use function count;

final readonly class TaskOutputFactory
{
    public function __construct(
        private ObjectMapperInterface $mapper,
        private CategoryOutputFactory $categoryOutputFactory,
        private TaskXpEvaluator $taskXpEvaluator,
    ) {
    }

    /**
     * @param TaskDataModel[] $tasks
     *
     * @return list<TaskDataOutput>
     */
    public function buildMany(array $tasks): array
    {
        $outputs = [];
        foreach ($tasks as $task) {
            $outputs[] = $this->buildOne($task);
        }

        return $outputs;
    }

    public function buildOne(TaskDataModel $task): TaskDataOutput
    {
        $output = $this->mapper->map($task, TaskDataOutput::class);

        $output->state = $this->stateOf($task);
        $output->parentId = $task->parent?->id;
        $output->todoId = (int) $task->todo->id;
        $output->experience = $this->experienceOf($task);

        if (null !== $task->category) {
            $output->category = $this->categoryOutputFactory->buildOne($task->category);
        }

        // The recursion stops by itself: a subtask never has subtasks, and asking for them
        // would be a query per row.
        if (null === $task->parent) {
            $output->subtasks = $this->buildMany($task->subtasks->toArray());
        }

        return $output;
    }

    /**
     * Reads a task's state off its own progress. Nothing here is stored: the only thing a person
     * sets is "done", and the two middle states exist only for a task that has subtasks.
     */
    private function stateOf(TaskDataModel $task): string
    {
        if (null !== $task->completedAt) {
            return TaskStateRegistry::DONE;
        }

        // A subtask cannot itself have subtasks, so the two derived states never apply to it —
        // and asking its always-empty collection would fire a query for nothing.
        if (null !== $task->parent) {
            return TaskStateRegistry::TO_DO;
        }

        $subtaskCount = $task->subtasks->count();

        if (0 === $subtaskCount) {
            // A task without subtasks cannot be "started": it goes straight to done.
            return TaskStateRegistry::TO_DO;
        }

        $openCount = count($task->getOpenSubtasks());

        if ($subtaskCount === $openCount) {
            return TaskStateRegistry::TO_DO;
        }

        if (0 === $openCount) {
            return TaskStateRegistry::READY_TO_CLOSE;
        }

        return TaskStateRegistry::IN_PROGRESS;
    }

    /** What the task earns once done. */
    private function experienceOf(TaskDataModel $task): int
    {
        return array_sum(array_map(
            static fn (ExperienceGainDataModel $gain): int => $gain->amount,
            $this->taskXpEvaluator->evaluate($task),
        ));
    }
}
