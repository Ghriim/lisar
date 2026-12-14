<?php

declare(strict_types=1);

namespace App\UseCase\Habits;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Habits\HabitDataOutput;
use App\Domain\Factory\OutputFactory\Habits\HabitOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Provider\Habits\HabitEntryProviderGateway;
use App\Domain\Gateway\Provider\Habits\HabitSubscriptionProviderGateway;
use App\Domain\Gateway\Provider\Planning\HabitPlanningEntryProviderGateway;
use App\Domain\Planning\HabitPlanningCalendar;
use App\Domain\Validation\Validator\Habits\ListTodayHabitsValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

use function sprintf;
use function usort;

/**
 * The habits the day in progress asks for, as the dashboard lists them: the kept ones planned
 * today, or with no planning at all, each with its last seven days. A habit its planning skips
 * today is not in it. The ones still to do today come first, those kept after, each group by name.
 * It writes nothing.
 */
final readonly class ListTodayHabitsUseCase implements UseCaseInterface
{
    public function __construct(
        private ListTodayHabitsValidator $validator,
        private HabitSubscriptionProviderGateway $habitSubscriptionProviderGateway,
        private HabitEntryProviderGateway $habitEntryProviderGateway,
        private HabitPlanningEntryProviderGateway $habitPlanningEntryProviderGateway,
        private HabitPlanningCalendar $planningCalendar,
        private HabitOutputFactory $outputFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    /**
     * @return list<HabitDataOutput>
     *
     * @throws DataModelNotFoundException
     */
    public function execute(UserDataModel $currentUser): array
    {
        $this->validator->validate($currentUser);

        $today = $this->clock->today();
        $planningEntries = $this->habitPlanningEntryProviderGateway->findAllForOwner($currentUser);
        // Back to where the planning starts, for the runs; the window is in it.
        $since = $this->planningCalendar->historyStart($planningEntries, $today->modify(sprintf('-%d days', HabitOutputFactory::WINDOW_IN_DAYS - 1)));

        $plannedDays = $this->planningCalendar->plannedDaysBetween($planningEntries, $since, $today);
        $subscriptions = $this->planningCalendar->plannedOn($this->habitSubscriptionProviderGateway->findActiveForOwner($currentUser), $plannedDays, $today);
        $entries = $this->habitEntryProviderGateway->findForOwnerSince($currentUser, $since);

        $habits = $this->outputFactory->buildMany($subscriptions, $entries, $plannedDays, $today);
        // usort is stable: within each group, the gateway's order by name stays.
        usort($habits, static fn (HabitDataOutput $a, HabitDataOutput $b): int => $a->isCompletedToday <=> $b->isCompletedToday);

        return $habits;
    }
}
