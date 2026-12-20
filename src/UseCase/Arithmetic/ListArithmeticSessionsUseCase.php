<?php

declare(strict_types=1);

namespace App\UseCase\Arithmetic;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Arithmetic\ListArithmeticSessionsDataInput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticSessionDataOutput;
use App\Domain\DTO\Output\PaginatedListDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Arithmetic\ArithmeticSessionOutputFactory;
use App\Domain\Gateway\Provider\Arithmetic\ArithmeticSessionProviderGateway;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Validation\Validator\Arithmetic\ListArithmeticSessionsValidator;
use App\UseCase\UseCaseInterface;

/** The history of mental arithmetic: the caller's sessions, the latest first, a page at a time, each with what it earned. */
final readonly class ListArithmeticSessionsUseCase implements UseCaseInterface
{
    public function __construct(
        private ListArithmeticSessionsValidator $validator,
        private ArithmeticSessionProviderGateway $sessionProviderGateway,
        private ExperienceGainProviderGateway $experienceGainProviderGateway,
        private ArithmeticSessionOutputFactory $outputFactory,
    ) {
    }

    /**
     * @return PaginatedListDataOutput<ArithmeticSessionDataOutput>
     *
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, ListArithmeticSessionsDataInput $input = new ListArithmeticSessionsDataInput()): PaginatedListDataOutput
    {
        $this->validator->validate($currentUser, $input);

        $sessions = $this->sessionProviderGateway->findPageForOwner($currentUser, $input->getOffset(), $input->perPage);

        return $this->outputFactory->buildPaginated(
            $sessions,
            $this->experienceGainProviderGateway->sumByArithmeticSession($sessions),
            $this->sessionProviderGateway->countForOwner($currentUser),
            $input->page,
            $input->perPage,
        );
    }
}
