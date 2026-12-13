<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Todo;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\Output\Todo\TaskDataOutput;
use App\Domain\Factory\OutputFactory\Category\CategoryOutputFactory;
use App\Domain\Gamification\XpEvaluator\TaskXpEvaluator;
use App\Domain\Todo\TaskState;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

final readonly class TaskOutputFactory
{
    public function __construct(
        private ObjectMapperInterface $mapper,
        private TaskState $taskState,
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

        $output->state = $this->taskState->resolve($task);
        $output->parentId = $task->parent?->id;
        $output->todoId = (int) $task->todo->id;
        $output->experience = $this->experienceOf($task);

        if (null !== $task->category) {
            $output->category = $this->categoryOutputFactory->buildOne($task->category);
        }

        // The recursion stops by itself: a subtask never has subtasks, and asking for them
        // would be a query per row.
        if (false === $task->isSubtask()) {
            $output->subtasks = $this->buildMany($task->subtasks->toArray());
        }

        return $output;
    }

    /** What the task earns once done, or null for a subtask, which earns nothing. */
    private function experienceOf(TaskDataModel $task): ?int
    {
        $gains = $this->taskXpEvaluator->evaluate($task);

        return [] === $gains ? null : array_sum(array_map(static fn (ExperienceGainDataModel $gain): int => $gain->amount, $gains));
    }
}
