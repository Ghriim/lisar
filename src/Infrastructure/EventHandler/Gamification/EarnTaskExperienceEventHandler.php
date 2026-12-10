<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Todo\TaskUpdatedEvent;
use App\Domain\Gamification\TaskExperience;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Infrastructure\EventHandler\EventHandlerInterface;
use LogicException;

/**
 * A root task done earns its experience (TaskExperience); reopened, it takes back exactly what it
 * earned. An edit that neither completes nor reopens it moves nothing: what was earned stays as it
 * was earned.
 */
final readonly class EarnTaskExperienceEventHandler implements EventHandlerInterface
{
    public function __construct(
        private TaskExperience $taskExperience,
        private ExperienceGainPersisterGateway $experienceGainPersisterGateway,
    ) {
    }

    public static function getSupportedEvents(): array
    {
        return [TaskUpdatedEvent::class];
    }

    public function handle(EventInterface $event): void
    {
        if (false === $event instanceof TaskUpdatedEvent) {
            throw new LogicException(sprintf('%s does not handle %s.', self::class, $event::class));
        }

        $task = $event->task;

        if (true === $event->reopens) {
            $this->experienceGainPersisterGateway->deleteAllForTask($task);

            return;
        }

        $amount = $this->taskExperience->amountFor($task);
        if (false === $event->completes || null === $amount || null === $task->completedAt) {
            return;
        }

        $gain = new ExperienceGainDataModel();
        $gain->owner = $task->owner;
        $gain->stat = $this->taskExperience->statFor($task);
        $gain->amount = $amount;
        $gain->earnedAt = $task->completedAt;
        $gain->task = $task;

        $this->experienceGainPersisterGateway->create($gain);
    }
}
