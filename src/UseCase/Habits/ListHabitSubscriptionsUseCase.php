<?php

declare(strict_types=1);

namespace App\UseCase\Habits;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Habits\HabitSubscriptionDataOutput;
use App\Domain\Factory\OutputFactory\Habits\HabitSubscriptionOutputFactory;
use App\Domain\Gateway\Provider\Habits\HabitProviderGateway;
use App\Domain\Gateway\Provider\Habits\HabitSubscriptionProviderGateway;
use App\Domain\Gateway\Provider\Planning\HabitPlanningEntryProviderGateway;
use App\Domain\Validation\Validator\Habits\ListHabitSubscriptionsValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/**
 * The catalogue to subscribe from: every active habit, each flagged with whether it is kept, and
 * a kept one with the schedules of its planning entries.
 */
final readonly class ListHabitSubscriptionsUseCase implements UseCaseInterface
{
    public function __construct(
        private ListHabitSubscriptionsValidator $validator,
        private HabitProviderGateway $habitProviderGateway,
        private HabitSubscriptionProviderGateway $habitSubscriptionProviderGateway,
        private HabitPlanningEntryProviderGateway $habitPlanningEntryProviderGateway,
        private HabitSubscriptionOutputFactory $outputFactory,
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

        $entriesByHabitId = [];
        foreach ($this->habitSubscriptionProviderGateway->findActiveForOwner($currentUser) as $subscription) {
            $entriesByHabitId[$subscription->habit->id ?? 0] = [];
        }
        foreach ($this->habitPlanningEntryProviderGateway->findAllForOwner($currentUser) as $entry) {
            $entriesByHabitId[$entry->subscription->habit->id ?? 0][] = $entry;
        }

        return $this->outputFactory->buildMany(
            $this->habitProviderGateway->findAllActive(),
            $entriesByHabitId,
        );
    }
}
