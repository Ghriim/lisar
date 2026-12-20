<?php

declare(strict_types=1);

namespace App\UseCase\Arithmetic;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Arithmetic\ArithmeticOverviewDataOutput;
use App\Domain\Factory\OutputFactory\Arithmetic\ArithmeticOverviewOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Provider\Arithmetic\ArithmeticSessionProviderGateway;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\UseCase\UseCaseInterface;

/** The screen of mental arithmetic for the caller: each level, open or not, and its record; what today has earned. */
final readonly class GetArithmeticOverviewUseCase implements UseCaseInterface
{
    public function __construct(
        private ArithmeticSessionProviderGateway $sessionProviderGateway,
        private ExperienceGainProviderGateway $experienceGainProviderGateway,
        private DayClockContractGateway $clock,
        private ArithmeticOverviewOutputFactory $outputFactory,
    ) {
    }

    public function execute(UserDataModel $currentUser): ArithmeticOverviewDataOutput
    {
        $today = $this->clock->today();

        return $this->outputFactory->buildOne(
            $this->sessionProviderGateway->findRecordByLevelForOwner($currentUser),
            $this->experienceGainProviderGateway->sumArithmeticForOwnerBetween(
                $currentUser,
                $this->clock->asStoredInstant($today),
                $this->clock->asStoredInstant($today->modify('+1 day')),
            ),
        );
    }
}
