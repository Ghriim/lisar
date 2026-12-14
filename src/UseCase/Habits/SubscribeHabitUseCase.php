<?php

declare(strict_types=1);

namespace App\UseCase\Habits;

use App\Domain\DTO\DataModel\Habits\HabitDataModel;
use App\Domain\DTO\DataModel\Habits\HabitSubscriptionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Habits\HabitSubscriptionDataOutput;
use App\Domain\Factory\OutputFactory\Habits\HabitOutputFactory;
use App\Domain\Factory\OutputFactory\Habits\HabitSubscriptionOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Persister\Habits\HabitSubscriptionPersisterGateway;
use App\Domain\Gateway\Provider\Habits\HabitEntryProviderGateway;
use App\Domain\Gateway\Provider\Habits\HabitProviderGateway;
use App\Domain\Gateway\Provider\Habits\HabitSubscriptionProviderGateway;
use App\Domain\Gateway\Provider\Planning\HabitPlanningEntryProviderGateway;
use App\Domain\Planning\HabitPlanningCalendar;
use App\Domain\Validation\Validator\Habits\SubscribeHabitValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

use function sprintf;

/**
 * Taking a habit on. Resuming a dropped one reactivates the same subscription rather than making a
 * second — so its past is kept, not started over.
 */
final readonly class SubscribeHabitUseCase implements UseCaseInterface
{
    public function __construct(
        private SubscribeHabitValidator $validator,
        private HabitProviderGateway $habitProviderGateway,
        private HabitSubscriptionProviderGateway $habitSubscriptionProviderGateway,
        private HabitSubscriptionPersisterGateway $habitSubscriptionPersisterGateway,
        private HabitPlanningEntryProviderGateway $habitPlanningEntryProviderGateway,
        private HabitEntryProviderGateway $habitEntryProviderGateway,
        private HabitPlanningCalendar $planningCalendar,
        private HabitOutputFactory $habitOutputFactory,
        private HabitSubscriptionOutputFactory $outputFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     */
    public function execute(UserDataModel $currentUser, int $habitId): HabitSubscriptionDataOutput
    {
        $habit = $this->habitProviderGateway->findOneById($habitId);
        if (null === $habit || false === $habit->isActive) {
            throw new DataModelNotFoundException(HabitDataModel::class);
        }

        $this->validator->validate($currentUser);

        $subscription = $this->habitSubscriptionProviderGateway->findOneForOwnerAndHabit($currentUser, $habit);

        if (null === $subscription) {
            $subscription = new HabitSubscriptionDataModel();
            $subscription->owner = $currentUser;
            $subscription->habit = $habit;
            $subscription->isActive = true;

            $this->habitSubscriptionPersisterGateway->create($subscription);
        } else {
            $subscription->isActive = true;

            $this->habitSubscriptionPersisterGateway->update($subscription);
        }

        // The entries the subscription's event just wrote, read back.
        $planningEntries = $this->habitPlanningEntryProviderGateway->findForSubscription($subscription);

        // Its line: a resumed habit picks its past back up.
        $today = $this->clock->today();
        $since = $this->planningCalendar->historyStart($planningEntries, $today->modify(sprintf('-%d days', HabitOutputFactory::WINDOW_IN_DAYS - 1)));
        $kept = $this->habitOutputFactory->buildOne(
            $subscription,
            $this->habitEntryProviderGateway->findForSubscriptionSince($subscription, $since),
            $this->planningCalendar->plannedDaysBetween($planningEntries, $since, $today)[$subscription->id] ?? null,
            $today,
        );

        return $this->outputFactory->buildOne($habit, $planningEntries, $kept);
    }
}
