<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Habits\HabitEntryCreatedEvent;
use App\Domain\DTO\Event\Habits\HabitEntryUpdatedEvent;
use App\Domain\Gamification\XpEvaluator\HabitXpEvaluator;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Infrastructure\EventHandler\EventHandlerInterface;
use LogicException;

/**
 * A habit day kept — by hand or by its tracker, planned or not — earns what HabitXpEvaluator gives
 * it; unkept, it takes back exactly what it earned. A write that neither keeps nor unkeeps the day
 * moves nothing.
 */
final readonly class EarnHabitExperienceEventHandler implements EventHandlerInterface
{
    public function __construct(
        private HabitXpEvaluator $habitXpEvaluator,
        private ExperienceGainPersisterGateway $experienceGainPersisterGateway,
    ) {
    }

    public static function getSupportedEvents(): array
    {
        return [HabitEntryCreatedEvent::class, HabitEntryUpdatedEvent::class];
    }

    public function handle(EventInterface $event): void
    {
        if ($event instanceof HabitEntryCreatedEvent) {
            if (true === $event->entry->isCompleted) {
                $this->earn($event->entry);
            }

            return;
        }

        if (false === $event instanceof HabitEntryUpdatedEvent) {
            throw new LogicException(sprintf('%s does not handle %s.', self::class, $event::class));
        }

        if (true === $event->unkeeps) {
            $this->experienceGainPersisterGateway->deleteAllForHabitEntry($event->entry);
        } elseif (true === $event->keeps) {
            $this->earn($event->entry);
        }
    }

    private function earn(HabitEntryDataModel $entry): void
    {
        foreach ($this->habitXpEvaluator->evaluate($entry) as $gain) {
            $this->experienceGainPersisterGateway->create($gain);
        }
    }
}
