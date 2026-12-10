<?php

declare(strict_types=1);

namespace App\UseCase\Habits;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Habits\HabitSummaryDataOutput;
use App\Domain\Factory\OutputFactory\Habits\HabitSummaryOutputFactory;
use App\Domain\Gateway\Provider\Habits\HabitSubscriptionProviderGateway;
use App\Domain\Validation\Validator\Habits\ListHabitsValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/** The person's kept habits, named only, to choose one from — the planning's form. It writes nothing. */
final readonly class ListHabitsUseCase implements UseCaseInterface
{
    public function __construct(
        private ListHabitsValidator $validator,
        private HabitSubscriptionProviderGateway $habitSubscriptionProviderGateway,
        private HabitSummaryOutputFactory $outputFactory,
    ) {
    }

    /**
     * @return list<HabitSummaryDataOutput>
     *
     * @throws DataModelNotFoundException
     */
    public function execute(UserDataModel $currentUser): array
    {
        $this->validator->validate($currentUser);

        return $this->outputFactory->buildMany($this->habitSubscriptionProviderGateway->findActiveForOwner($currentUser));
    }
}
