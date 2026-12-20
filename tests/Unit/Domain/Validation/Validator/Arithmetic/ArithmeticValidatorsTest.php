<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Arithmetic\CreateArithmeticSessionDataInput;
use App\Domain\DTO\Input\Arithmetic\ListArithmeticSessionsDataInput;
use App\Domain\DTO\Input\Arithmetic\UpdateArithmeticQuestionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Arithmetic\ArithmeticLevelUnlockedConstraint;
use App\Domain\Validation\Constraint\Arithmetic\ArithmeticQuestionOpenConstraint;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Validator\Arithmetic\CreateArithmeticSessionValidator;
use App\Domain\Validation\Validator\Arithmetic\ListArithmeticSessionsValidator;
use App\Domain\Validation\Validator\Arithmetic\UpdateArithmeticQuestionValidator;
use App\Tests\CurrentUserTrait;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ArithmeticValidatorsTest extends TestCase
{
    use CurrentUserTrait;

    private const string STARTED_AT = '2026-12-20T10:00:00+00:00';

    private ValidatorInterface $symfonyValidator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->symfonyValidator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    /** Level 1 always; the next once the one before had 15 right answers in a session. */
    public function testCreateSessionLetsAnOpenLevelStart(): void
    {
        $this->expectNotToPerformAssertions();

        $this->createValidator()->validate($this->anyCurrentUser(), new CreateArithmeticSessionDataInput(1), []);
        $this->createValidator()->validate($this->anyCurrentUser(), new CreateArithmeticSessionDataInput(2), [1 => 15]);
        $this->createValidator()->validate($this->anyCurrentUser(), new CreateArithmeticSessionDataInput(5), [1 => 20, 2 => 15, 3 => 18, 4 => 15]);
    }

    public function testCreateSessionRefusesALevelNotOpenYet(): void
    {
        $this->assertRefused(
            CreateArithmeticSessionValidator::ERROR_CODE,
            ['level' => [ArithmeticLevelUnlockedConstraint::LEVEL_LOCKED]],
            fn () => $this->createValidator()->validate($this->anyCurrentUser(), new CreateArithmeticSessionDataInput(3), [1 => 20, 2 => 14]),
        );
    }

    public function testCreateSessionRefusesNoLevelOrOneOutsideTheFive(): void
    {
        $this->assertRefused(
            CreateArithmeticSessionValidator::ERROR_CODE,
            ['level' => ['level_required']],
            fn () => $this->createValidator()->validate($this->anyCurrentUser(), new CreateArithmeticSessionDataInput(), []),
        );
        $this->assertRefused(
            CreateArithmeticSessionValidator::ERROR_CODE,
            ['level' => ['level_invalid']],
            fn () => $this->createValidator()->validate($this->anyCurrentUser(), new CreateArithmeticSessionDataInput(6), []),
        );
    }

    /** Within its 60 seconds, to the second. */
    public function testUpdateQuestionTakesAnAnswerWithinTheSession(): void
    {
        $this->expectNotToPerformAssertions();

        $question = $this->questionOf($this->anyCurrentUser());
        $this->updateValidator()->validate($this->anyCurrentUser(), $question, new UpdateArithmeticQuestionDataInput(4), new DateTimeImmutable('2026-12-20T10:01:00+00:00'));
    }

    public function testUpdateQuestionRefusesAnAnswerPastTheSession(): void
    {
        $this->assertRefused(
            UpdateArithmeticQuestionValidator::ERROR_CODE,
            ['id' => [ArithmeticQuestionOpenConstraint::SESSION_OVER]],
            fn () => $this->updateValidator()->validate($this->anyCurrentUser(), $this->questionOf($this->anyCurrentUser()), new UpdateArithmeticQuestionDataInput(4), new DateTimeImmutable('2026-12-20T10:01:01+00:00')),
        );
    }

    public function testUpdateQuestionRefusesACalculationAnsweredAlreadyAndNoAnswerAtOnce(): void
    {
        $question = $this->questionOf($this->anyCurrentUser());
        $question->answeredAt = new DateTimeImmutable(self::STARTED_AT);

        $this->assertRefused(
            UpdateArithmeticQuestionValidator::ERROR_CODE,
            ['answer' => ['answer_required'], 'id' => [ArithmeticQuestionOpenConstraint::QUESTION_ALREADY_ANSWERED]],
            fn () => $this->updateValidator()->validate($this->anyCurrentUser(), $question, new UpdateArithmeticQuestionDataInput(), new DateTimeImmutable(self::STARTED_AT)),
        );
    }

    public function testUpdateQuestionRefusesSomeoneElsesCalculation(): void
    {
        $this->assertRefused(
            UpdateArithmeticQuestionValidator::ERROR_CODE,
            ['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]],
            fn () => $this->updateValidator()->validate($this->currentUser(2), $this->questionOf($this->currentUser(1)), new UpdateArithmeticQuestionDataInput(4), new DateTimeImmutable(self::STARTED_AT)),
        );
    }

    public function testListSessionsRefusesAPageBelowOne(): void
    {
        (new ListArithmeticSessionsValidator($this->symfonyValidator))->validate($this->anyCurrentUser(), new ListArithmeticSessionsDataInput());

        $this->assertRefused(
            ListArithmeticSessionsValidator::ERROR_CODE,
            ['page' => ['page_invalid']],
            fn () => (new ListArithmeticSessionsValidator($this->symfonyValidator))->validate($this->anyCurrentUser(), new ListArithmeticSessionsDataInput(page: 0)),
        );
    }

    private function createValidator(): CreateArithmeticSessionValidator
    {
        return new CreateArithmeticSessionValidator($this->symfonyValidator);
    }

    private function updateValidator(): UpdateArithmeticQuestionValidator
    {
        return new UpdateArithmeticQuestionValidator($this->symfonyValidator);
    }

    private function questionOf(UserDataModel $owner): ArithmeticQuestionDataModel
    {
        $session = new ArithmeticSessionDataModel();
        $session->owner = $owner;
        $session->level = 1;
        $session->startedAt = new DateTimeImmutable(self::STARTED_AT);

        $question = new ArithmeticQuestionDataModel();
        $question->session = $session;
        $question->expression = '2 + 2';
        $question->answerInTenths = 40;
        $question->askedAt = new DateTimeImmutable(self::STARTED_AT);

        return $question;
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(string $errorCode, array $violations, callable $validate): void
    {
        try {
            $validate();
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame($errorCode, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        }
    }
}
