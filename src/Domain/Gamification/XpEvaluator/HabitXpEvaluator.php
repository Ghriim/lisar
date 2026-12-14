<?php

declare(strict_types=1);

namespace App\Domain\Gamification\XpEvaluator;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Provider\Habits\HabitEntryProviderGateway;
use App\Domain\Gateway\Provider\Planning\HabitPlanningEntryProviderGateway;
use App\Domain\Planning\HabitPlanningCalendar;
use App\Domain\Planning\HabitRun;
use App\Domain\Registry\Gamification\StatRegistry;

/**
 * What a kept habit day earns, and where: 20, planned or not, to the habit's category's stat —
 * Volonté in none. A long run earns more: +10 % once it has lasted 7 days, +15 % at 4 weeks, +20 %
 * at 12 weeks, counted in calendar days (HabitRun); the day reaching a step already earns it. The
 * run is read off the habit's days back to where its planning starts, the day evaluated counted as
 * kept, whatever the read saw of it.
 *
 * @implements XpEvaluatorInterface<HabitEntryDataModel>
 */
final readonly class HabitXpEvaluator implements XpEvaluatorInterface
{
    private const int BASE = 20;

    /** run length in days => bonus percent, longest first */
    private const array BONUS_BY_RUN = [
        84 => 20,
        28 => 15,
        7 => 10,
    ];

    public function __construct(
        private ExperienceGainDataModelFactory $experienceGainDataModelFactory,
        private HabitRun $habitRun,
        private HabitPlanningCalendar $planningCalendar,
        private HabitPlanningEntryProviderGateway $habitPlanningEntryProviderGateway,
        private HabitEntryProviderGateway $habitEntryProviderGateway,
        private DayClockContractGateway $clock,
    ) {
    }

    public function evaluate(DataModelInterface $source): array
    {
        return [
            $this->experienceGainDataModelFactory->buildForHabitEntry(
                $source,
                $source->subscription->habit->category->stat ?? StatRegistry::UNFILED,
                intdiv(self::BASE * (100 + $this->bonusPercentFor($this->runLengthOf($source))), 100),
                $source->completedAt ?? $this->clock->now(),
            ),
        ];
    }

    private function runLengthOf(HabitEntryDataModel $entry): int
    {
        $subscription = $entry->subscription;
        $planningEntries = $this->habitPlanningEntryProviderGateway->findForSubscription($subscription);
        $since = $this->planningCalendar->historyStart($planningEntries, $entry->day);

        $keptDays = [];
        foreach ($this->habitEntryProviderGateway->findForSubscriptionSince($subscription, $since) as $habitDay) {
            $keptDays[$habitDay->day->format('Y-m-d')] = $habitDay->isCompleted;
        }
        $keptDays[$entry->day->format('Y-m-d')] = true;

        $plannedDays = $this->planningCalendar->plannedDaysBetween($planningEntries, $since, $entry->day)[(int) $subscription->id] ?? null;

        return $this->habitRun->lengthOn($plannedDays, $keptDays, $entry->day);
    }

    private function bonusPercentFor(int $runLength): int
    {
        foreach (self::BONUS_BY_RUN as $days => $percent) {
            if ($runLength >= $days) {
                return $percent;
            }
        }

        return 0;
    }
}
