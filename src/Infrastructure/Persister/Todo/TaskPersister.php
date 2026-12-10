<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Todo;

use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\Event\Todo\TaskUpdatedEvent;
use App\Domain\Event\EventDispatcherInterface;
use App\Domain\Gateway\Persister\Todo\TaskPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @extends AbstractBaseMysqlPersister<TaskDataModel>
 */
final class TaskPersister extends AbstractBaseMysqlPersister implements TaskPersisterGateway
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
        parent::__construct($entityManager);
    }

    public function create(TaskDataModel $task): TaskDataModel
    {
        return $this->persistCreate($task);
    }

    public function update(TaskDataModel $task): TaskDataModel
    {
        // Read before the flush forgets it: only the write that sets it marks the task done, only
        // the one that clears it reopens it.
        $wasDone = null !== $this->originalValueOf($task, 'completedAt');
        $completes = false === $wasDone && null !== $task->completedAt;
        $reopens = true === $wasDone && null === $task->completedAt;

        $this->inTransaction(function () use ($task, $completes, $reopens): void {
            $this->persistUpdate($task);
            $this->eventDispatcher->dispatch(new TaskUpdatedEvent($task, $completes, $reopens));
        });

        return $task;
    }

    public function delete(TaskDataModel $task): void
    {
        $this->persistDelete($task);
    }
}
