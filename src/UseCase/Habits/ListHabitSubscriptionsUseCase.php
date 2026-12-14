<?php

declare(strict_types=1);

namespace App\UseCase\Habits;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Habits\HabitSubscriptionDataOutput;
use App\Domain\Factory\OutputFactory\Habits\HabitOutputFactory;
use App\Domain\Factory\OutputFactory\Habits\HabitSubscriptionOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Provider\Habits\HabitEntryProviderGateway;
use App\Domain\Gateway\Provider\Habits\HabitProviderGateway;
use App\Domain\Gateway\Provider\Habits\HabitSubscriptionProviderGateway;
use App\Domain\Gateway\Provider\Planning\HabitPlanningEntryProviderGateway;
use App\Domain\Planning\HabitPlanningCalendar;
use App\Domain\Validation\Validator\Habits\ListHabitSubscriptionsValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

use function sprintf;

/**
 * The catalogue: every active habit, each flagged with whether it is kept, and a kept one with the
 * schedules of its planning entries and its line — its last seven days, its run, today. It writes
 * nothing.
 */
final readonly class ListHabitSubscriptionsUseCase implements UseCaseInterface
{
    public function __construct(
        private ListHabitSubscriptionsValidator $validator,
        private HabitProviderGateway $habitProviderGateway,
        private HabitSubscriptionProviderGateway $habitSubscriptionProviderGateway,
        private HabitPlanningEntryProviderGateway $habitPlanningEntryProviderGateway,
        private HabitEntryProviderGateway $habitEntryProviderGateway,
        private HabitPlanningCalendar $planningCalendar,
        private HabitOutputFactory $habitOutputFactory,
        private HabitSubscriptionOutputFactory $outputFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    /**
     * @return list<HabitSubscriptionDataOutput>
     *
     * @throws DataModelNotFoundException
     */
    public function execute(UserDataModel $currentUser): array
    {
        $this->validator->validate($currentUser);

        $subscriptions = $this->habitSubscriptionProviderGateway->findActiveForOwner($currentUser);
        $planningEntries = $this->habitPlanningEntryProviderGateway->findAllForOwner($currentUser);

        $entriesByHabitId = [];
        foreach ($subscriptions as $subscription) {
            $entriesByHabitId[$subscription->habit->id ?? 0] = [];
        }
        foreach ($planningEntries as $entry) {
            $entriesByHabitId[$entry->subscription->habit->id ?? 0][] = $entry;
        }

        // The kept habits' lines, as the dashboard reads them — every kept habit, planned today or not.
        $today = $this->clock->today();
        $since = $this->planningCalendar->historyStart($planningEntries, $today->modify(sprintf('-%d days', HabitOutputFactory::WINDOW_IN_DAYS - 1)));
        $keptByHabitId = [];
        foreach ($this->habitOutputFactory->buildMany(
            $subscriptions,
            $this->habitEntryProviderGateway->findForOwnerSince($currentUser, $since),
            $this->planningCalendar->plannedDaysBetween($planningEntries, $since, $today),
            $today,
        ) as $kept) {
            $keptByHabitId[$kept->habitId] = $kept;
        }

        return $this->outputFactory->buildMany(
            $this->habitProviderGateway->findAllActive(),
            $entriesByHabitId,
            $keptByHabitId,
        );
    }
}
