<?php

declare(strict_types=1);

namespace App\UseCase\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Arithmetic\UpdateArithmeticQuestionDataInput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticSessionDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Arithmetic\ArithmeticSessionOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Persister\Arithmetic\ArithmeticQuestionPersisterGateway;
use App\Domain\Gateway\Persister\Arithmetic\ArithmeticSessionPersisterGateway;
use App\Domain\Gateway\Provider\Arithmetic\ArithmeticQuestionProviderGateway;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Generator\Arithmetic\EquationGenerator;
use App\Domain\Validation\Validator\Arithmetic\UpdateArithmeticQuestionValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use LogicException;

use function abs;
use function round;

/**
 * Answering a calculation of a session in progress: the server corrects it — right when it is the
 * result, to the tenth — and draws the next. A right answer earns (ArithmeticQuestionPersister
 * raises it); a wrong one costs the time it took.
 */
final readonly class UpdateArithmeticQuestionUseCase implements UseCaseInterface
{
    private const int TENTH = 10;

    /** How far from a tenth an answer may be and still be that tenth: what a float carries of 3.5. */
    private const float TOLERANCE = 0.000001;

    public function __construct(
        private UpdateArithmeticQuestionValidator $validator,
        private ArithmeticQuestionProviderGateway $questionProviderGateway,
        private ArithmeticQuestionPersisterGateway $questionPersisterGateway,
        private ArithmeticSessionPersisterGateway $sessionPersisterGateway,
        private EquationGenerator $equationGenerator,
        private ExperienceGainProviderGateway $experienceGainProviderGateway,
        private DayClockContractGateway $clock,
        private ArithmeticSessionOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $questionId, UpdateArithmeticQuestionDataInput $input): ArithmeticSessionDataOutput
    {
        $question = $this->questionProviderGateway->findOneById($questionId);
        if (null === $question) {
            throw new DataModelNotFoundException(ArithmeticQuestionDataModel::class);
        }
        $now = $this->clock->now();

        $this->validator->validate($currentUser, $question, $input, $now);

        $answer = ($input->answer ?? throw new LogicException('The validator lets no answer through without its number.')) * self::TENTH;
        $question->givenAnswerInTenths = (int) round($answer);
        // 3,55 is no tenth: it is not 3,5 nor 3,6, it is wrong.
        $question->isRight = abs($answer - $question->givenAnswerInTenths) < self::TOLERANCE && $question->givenAnswerInTenths === $question->answerInTenths;
        $question->answeredAt = $now;

        $session = $question->session;
        ++$session->answerCount;
        if (true === $question->isRight) {
            ++$session->rightAnswerCount;
        }

        // The calculation first: a flush writes everything changed, and the session's own would
        // hide from the calculation's persister that it was unanswered — so that it earns.
        $this->questionPersisterGateway->update($question);
        $this->sessionPersisterGateway->update($session);
        $next = $this->questionPersisterGateway->create($this->equationGenerator->generate($session, $now));

        return $this->outputFactory->buildOne(
            $session,
            $this->experienceGainProviderGateway->sumByArithmeticSession([$session])[(int) $session->id] ?? 0,
            $question,
            $next,
        );
    }
}
