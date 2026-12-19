<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\Evaluator\Gamification\ReadingXpEvaluator;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Infrastructure\EventHandler\EventHandlerInterface;
use LogicException;

/**
 * A reading ended earns what ReadingXpEvaluator gives it; reopened, it takes back exactly what it
 * earned; ended otherwise — read rather than abandoned, another stopping page — it takes back
 * and earns again by what it now holds. Its page moving, or its start, moves nothing.
 */
final readonly class EarnReadingExperienceEventHandler implements EventHandlerInterface
{
    public function __construct(
        private ReadingXpEvaluator $readingXpEvaluator,
        private ExperienceGainPersisterGateway $experienceGainPersisterGateway,
    ) {
    }

    public static function getSupportedEvents(): array
    {
        return [ReadingUpdatedEvent::class];
    }

    public function handle(EventInterface $event): void
    {
        if (false === $event instanceof ReadingUpdatedEvent) {
            throw new LogicException(sprintf('%s does not handle %s.', self::class, $event::class));
        }

        if (true === $event->takesBack) {
            $this->experienceGainPersisterGateway->deleteAllForReading($event->reading);
        }

        if (false === $event->ends) {
            return;
        }

        foreach ($this->readingXpEvaluator->evaluate($event->reading) as $gain) {
            $this->experienceGainPersisterGateway->create($gain);
        }
    }
}
