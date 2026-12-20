<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\Event\Arithmetic\ArithmeticQuestionUpdatedEvent;
use App\Domain\DTO\Input\Arithmetic\CreateArithmeticSessionDataInput;
use App\Domain\DTO\Input\Arithmetic\UpdateArithmeticQuestionDataInput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticSessionDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Arithmetic\ArithmeticQuestionOpenConstraint;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Validator\Arithmetic\UpdateArithmeticQuestionValidator;
use App\Fixtures\Arithmetic\ArithmeticFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Arithmetic\CreateArithmeticSessionUseCase;
use App\UseCase\Arithmetic\UpdateArithmeticQuestionUseCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Answering the calculations of a session Alice just started at level 2. */
final class UpdateArithmeticQuestionUseCaseTest extends KernelTestCase
{
    use ArithmeticTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private UpdateArithmeticQuestionUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(UpdateArithmeticQuestionUseCase::class);
        $this->loadFixtures(ArithmeticFixtures::class);
    }

    /** Corrected right, counted, and the next calculation drawn. */
    public function testARightAnswerIsCorrectedAndTheNextCalculationDrawn(): void
    {
        $questionId = $this->started()->question?->id ?? 0;
        $result = $this->resultOf($questionId);

        $output = $this->useCase->execute($this->alice(), $questionId, new UpdateArithmeticQuestionDataInput($result));

        self::assertSame([1, 1], [$output->rightAnswerCount, $output->answerCount]);
        self::assertSame([$questionId, $result, $result, true], [$output->correction?->id, $output->correction?->answer, $output->correction?->givenAnswer, $output->correction?->isRight]);
        self::assertNotNull($output->question);
        self::assertNotSame($questionId, $output->question->id);
        self::assertNull($output->question->answer);

        $reread = $this->rereadQuestion($questionId);
        self::assertTrue($reread->isRight);
        self::assertNotNull($reread->answeredAt);
        self::assertSame(1, $reread->session->rightAnswerCount);

        // It earns: the persister says so.
        self::assertTrue($this->assertEventRaised(ArithmeticQuestionUpdatedEvent::class)->answersRight);
    }

    /** Wrong: counted as an answer, not as a right one, the result shown; it earns nothing. */
    public function testAWrongAnswerCostsTheTimeItTook(): void
    {
        $questionId = $this->started()->question?->id ?? 0;
        $result = $this->resultOf($questionId);

        $output = $this->useCase->execute($this->alice(), $questionId, new UpdateArithmeticQuestionDataInput($result + 1));

        self::assertSame([0, 1], [$output->rightAnswerCount, $output->answerCount]);
        self::assertSame([$result, $result + 1, false], [$output->correction?->answer, $output->correction?->givenAnswer, $output->correction?->isRight]);
        self::assertNotNull($output->question);
        self::assertFalse($this->assertEventRaised(ArithmeticQuestionUpdatedEvent::class)->answersRight);
    }

    /** A hundredth is no tenth: 0,05 past the result is wrong, not rounded to it. */
    public function testAnAnswerBetweenTwoTenthsIsWrong(): void
    {
        $questionId = $this->started()->question?->id ?? 0;

        $output = $this->useCase->execute($this->alice(), $questionId, new UpdateArithmeticQuestionDataInput($this->resultOf($questionId) + 0.04));

        self::assertFalse($output->correction?->isRight);
    }

    public function testItRefusesACalculationAnsweredAlready(): void
    {
        $questionId = $this->started()->question?->id ?? 0;
        $this->useCase->execute($this->alice(), $questionId, new UpdateArithmeticQuestionDataInput(1));

        $this->assertRefused(['id' => [ArithmeticQuestionOpenConstraint::QUESTION_ALREADY_ANSWERED]], fn () => $this->useCase->execute($this->alice(), $questionId, new UpdateArithmeticQuestionDataInput(1)));
    }

    /** Past its 60 seconds, the session takes no more answers. */
    public function testItRefusesAnAnswerPastTheSession(): void
    {
        $session = $this->started();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQueryBuilder()
            ->update(ArithmeticSessionDataModel::class, 'session')
            ->set('session.startedAt', ':startedAt')
            ->where('session.id = :id')
            ->setParameter('startedAt', new DateTimeImmutable('-61 seconds'))
            ->setParameter('id', $session->id)
            ->getQuery()
            ->execute();
        $entityManager->clear();

        $this->assertRefused(['id' => [ArithmeticQuestionOpenConstraint::SESSION_OVER]], fn () => $this->useCase->execute($this->alice(), $session->question?->id ?? 0, new UpdateArithmeticQuestionDataInput(1)));
    }

    public function testItRefusesSomeoneElsesCalculation(): void
    {
        $questionId = $this->started()->question?->id ?? 0;

        $this->assertRefused(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], fn () => $this->useCase->execute($this->admin(), $questionId, new UpdateArithmeticQuestionDataInput(1)));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $questionId = $this->started()->question?->id ?? 0;

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $questionId, new UpdateArithmeticQuestionDataInput(1)));
    }

    private function started(): ArithmeticSessionDataOutput
    {
        return self::getContainer()->get(CreateArithmeticSessionUseCase::class)->execute($this->alice(), new CreateArithmeticSessionDataInput(2));
    }

    /** The result of a calculation, read where the server keeps it. */
    private function resultOf(int $questionId): float
    {
        return $this->rereadQuestion($questionId)->answerInTenths / 10;
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(array $violations, callable $execute): void
    {
        try {
            $execute();
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateArithmeticQuestionValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        } catch (LogicException $exception) {
            self::fail($exception->getMessage());
        }
    }
}
