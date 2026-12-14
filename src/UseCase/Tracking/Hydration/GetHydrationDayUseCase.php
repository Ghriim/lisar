<?php

declare(strict_types=1);

namespace App\UseCase\Tracking\Hydration;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Tracking\Hydration\HydrationDayDataOutput;
use App\Domain\Factory\OutputFactory\Tracking\Hydration\HydrationDayOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Provider\Tracking\Hydration\HydrationDayProviderGateway;
use App\Domain\Validation\Validator\Tracking\Hydration\GetHydrationDayValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The day in progress. It writes nothing: a day exists from the moment something is logged on
 * it, and merely looking at the widget is not logging.
 */
final readonly class GetHydrationDayUseCase implements UseCaseInterface
{
    public function __construct(
        private GetHydrationDayValidator $validator,
        private HydrationDayProviderGateway $hydrationDayProviderGateway,
        private HydrationDayOutputFactory $outputFactory,
        private DayClockContractGateway $clock,
        #[Autowire('%hydration_daily_goal%')]
        private int $defaultGoalInMillilitres,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     */
    public function execute(UserDataModel $currentUser): HydrationDayDataOutput
    {
        $this->validator->validate($currentUser);

        $today = $this->clock->today();
        $day = $this->hydrationDayProviderGateway->findOneForOwnerAndDay($currentUser, $today);

        if (null === $day) {
            return $this->outputFactory->buildEmpty($today, $this->defaultGoalInMillilitres);
        }

        return $this->outputFactory->buildOne($day);
    }
}
