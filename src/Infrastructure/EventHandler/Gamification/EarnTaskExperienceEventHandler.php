<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Todo\TaskUpdatedEvent;
use App\Domain\Gamification\XpEvaluator\TaskXpEvaluator;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Infrastructure\EventHandler\EventHandlerInterface;
use LogicException;

/**
 * A task done earns what TaskXpEvaluator gives it; reopened, it takes back exactly what it earned.
 * An edit that neither completes nor reopens it moves nothing: what was earned stays as it was
 * earned.
 */
final readonly class EarnTaskExperienceEventHandler implements EventHandlerInterface
{
    public function __construct(
        private TaskXpEvaluator $taskXpEvaluator,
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

        if (false === $event->completes || null === $task->completedAt) {
            return;
        }

        foreach ($this->taskXpEvaluator->evaluate($task) as $gain) {
            $this->experienceGainPersisterGateway->create($gain);
        }
    }
}
