<?php

declare(strict_types=1);

namespace App\UseCase\Habits;

use App\Domain\DTO\DataModel\Habits\HabitDataModel;
use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\DataModel\Habits\HabitSubscriptionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Habits\HabitDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Habits\HabitOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Persister\Habits\HabitEntryPersisterGateway;
use App\Domain\Gateway\Provider\Habits\HabitEntryProviderGateway;
use App\Domain\Gateway\Provider\Habits\HabitProviderGateway;
use App\Domain\Gateway\Provider\Habits\HabitSubscriptionProviderGateway;
use App\Domain\Gateway\Provider\Planning\HabitPlanningEntryProviderGateway;
use App\Domain\Planning\HabitPlanningCalendar;
use App\Domain\Validation\Validator\Habits\UncompleteHabitValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use DateTimeImmutable;

use function sprintf;

/**
 * Un-ticking a manual habit for the day in progress — the undo of CompleteHabitUseCase, for the
 * mis-tap. Idempotent: a day that was not kept stays not kept.
 *
 * Only the day in progress, only a manual habit: a tracker habit is un-kept by its tracker, not by
 * hand.
 */
final readonly class UncompleteHabitUseCase implements UseCaseInterface
{
    public function __construct(
        private UncompleteHabitValidator $validator,
        private HabitProviderGateway $habitProviderGateway,
        private HabitSubscriptionProviderGateway $habitSubscriptionProviderGateway,
        private HabitEntryProviderGateway $habitEntryProviderGateway,
        private HabitEntryPersisterGateway $habitEntryPersisterGateway,
        private HabitPlanningEntryProviderGateway $habitPlanningEntryProviderGateway,
        private HabitPlanningCalendar $planningCalendar,
        private HabitOutputFactory $outputFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $habitId): HabitDataOutput
    {
        $habit = $this->habitProviderGateway->findOneById($habitId);
        if (null === $habit || false === $habit->isActive) {
            throw new DataModelNotFoundException(HabitDataModel::class);
        }

        $subscription = $this->habitSubscriptionProviderGateway->findOneForOwnerAndHabit($currentUser, $habit);
        if (null === $subscription || false === $subscription->isActive) {
            throw new DataModelNotFoundException(HabitSubscriptionDataModel::class);
        }

        $this->validator->validate($currentUser, $habit);

        $today = $this->clock->today();

        $planningEntries = $this->habitPlanningEntryProviderGateway->findForSubscription($subscription);
        // Back to where its planning starts, for its run; the window the output shows is in it, and
        // today's entry too.
        $since = $this->planningCalendar->historyStart($planningEntries, $today->modify(sprintf('-%d days', HabitOutputFactory::WINDOW_IN_DAYS - 1)));
        $entries = $this->habitEntryProviderGateway->findForSubscriptionSince($subscription, $since);
        $entry = $this->entryOn($entries, $today);
        // Only touch a row that was actually kept; an absent or already-unkept day needs nothing.
        if (null !== $entry && true === $entry->isCompleted) {
            $entry->isCompleted = false;
            $entry->completedAt = null;

            $this->habitEntryPersisterGateway->update($entry);
        }

        $plannedDays = $this->planningCalendar->plannedDaysBetween($planningEntries, $since, $today)[$subscription->id] ?? null;

        return $this->outputFactory->buildOne($subscription, $entries, $plannedDays, $today);
    }

    /**
     * Today's entry, picked out of the window rather than read on its own: the window holds it.
     *
     * @param list<HabitEntryDataModel> $entries
     */
    private function entryOn(array $entries, DateTimeImmutable $day): ?HabitEntryDataModel
    {
        foreach ($entries as $entry) {
            if ($day->format('Y-m-d') === $entry->day->format('Y-m-d')) {
                return $entry;
            }
        }

        return null;
    }
}
