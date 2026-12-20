<?php

declare(strict_types=1);

namespace App\UseCase\Arithmetic;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Arithmetic\CreateArithmeticSessionDataInput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticSessionDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\DataModelFactory\Arithmetic\ArithmeticSessionDataModelFactory;
use App\Domain\Factory\OutputFactory\Arithmetic\ArithmeticSessionOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Persister\Arithmetic\ArithmeticQuestionPersisterGateway;
use App\Domain\Gateway\Persister\Arithmetic\ArithmeticSessionPersisterGateway;
use App\Domain\Gateway\Provider\Arithmetic\ArithmeticSessionProviderGateway;
use App\Domain\Generator\Arithmetic\EquationGenerator;
use App\Domain\Validation\Validator\Arithmetic\CreateArithmeticSessionValidator;
use App\UseCase\UseCaseInterface;
use LogicException;

/**
 * Starting a session of mental arithmetic at a level open to the caller: its 60 seconds count from
 * now, and its first calculation comes with it.
 */
final readonly class CreateArithmeticSessionUseCase implements UseCaseInterface
{
    public function __construct(
        private CreateArithmeticSessionValidator $validator,
        private ArithmeticSessionProviderGateway $sessionProviderGateway,
        private ArithmeticSessionDataModelFactory $sessionFactory,
        private ArithmeticSessionPersisterGateway $sessionPersisterGateway,
        private EquationGenerator $equationGenerator,
        private ArithmeticQuestionPersisterGateway $questionPersisterGateway,
        private DayClockContractGateway $clock,
        private ArithmeticSessionOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, CreateArithmeticSessionDataInput $input): ArithmeticSessionDataOutput
    {
        $this->validator->validate($currentUser, $input, $this->sessionProviderGateway->findRecordByLevelForOwner($currentUser));

        $now = $this->clock->now();
        $session = $this->sessionPersisterGateway->create($this->sessionFactory->build(
            $currentUser,
            $input->level ?? throw new LogicException('The validator lets no session through without its level.'),
            $now,
        ));
        $question = $this->questionPersisterGateway->create($this->equationGenerator->generate($session, $now));

        return $this->outputFactory->buildOne($session, 0, null, $question);
    }
}
