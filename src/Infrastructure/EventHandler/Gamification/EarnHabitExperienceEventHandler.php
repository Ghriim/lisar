<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Habits\HabitEntryCreatedEvent;
use App\Domain\DTO\Event\Habits\HabitEntryUpdatedEvent;
use App\Domain\Gamification\HabitExperience;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Domain\Gateway\Provider\Habits\HabitEntryProviderGateway;
use App\Domain\Gateway\Provider\Planning\HabitPlanningEntryProviderGateway;
use App\Domain\Planning\HabitPlanningCalendar;
use App\Domain\Planning\HabitRun;
use App\Domain\Tracking\DayClock;
use App\Infrastructure\EventHandler\EventHandlerInterface;
use DateTimeImmutable;
use LogicException;

/**
 * A habit day kept — by hand or by its tracker, planned or not — earns its experience
 * (HabitExperience), more when it extends a long run (HabitRun); unkept, it takes back exactly what
 * it earned. A write that neither keeps nor unkeeps the day moves nothing.
 */
final readonly class EarnHabitExperienceEventHandler implements EventHandlerInterface
{
    public function __construct(
        private HabitExperience $habitExperience,
        private HabitRun $habitRun,
        private HabitPlanningCalendar $planningCalendar,
        private HabitPlanningEntryProviderGateway $habitPlanningEntryProviderGateway,
        private HabitEntryProviderGateway $habitEntryProviderGateway,
        private ExperienceGainPersisterGateway $experienceGainPersisterGateway,
        private DayClock $clock,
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
        $subscription = $entry->subscription;
        $planningEntries = $this->habitPlanningEntryProviderGateway->findForSubscription($subscription);
        $since = $this->planningCalendar->historyStart($planningEntries, $entry->day);

        $keptDays = [];
        foreach ($this->habitEntryProviderGateway->findForSubscriptionSince($subscription, $since) as $habitDay) {
            $keptDays[$habitDay->day->format('Y-m-d')] = $habitDay->isCompleted;
        }
        // The day just written, whatever the read above saw of it.
        $keptDays[$entry->day->format('Y-m-d')] = true;

        $plannedDays = $this->planningCalendar->plannedDaysBetween($planningEntries, $since, $entry->day)[(int) $subscription->id] ?? null;

        $gain = new ExperienceGainDataModel();
        $gain->owner = $subscription->owner;
        $gain->stat = $this->habitExperience->statFor($subscription);
        $gain->amount = $this->habitExperience->amountFor($this->habitRun->lengthOn($plannedDays, $keptDays, $entry->day));
        $gain->earnedAt = $entry->completedAt ?? DateTimeImmutable::createFromInterface($this->clock->now());
        $gain->habitEntry = $entry;

        $this->experienceGainPersisterGateway->create($gain);
    }
}
