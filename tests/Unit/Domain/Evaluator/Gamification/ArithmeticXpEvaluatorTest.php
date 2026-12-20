<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Evaluator\Gamification;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\Evaluator\Gamification\ArithmeticXpEvaluator;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Infrastructure\Clock\DayClock;
use App\Tests\CurrentUserTrait;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/** By the level, to Esprit; 1 000 a day at most. */
final class ArithmeticXpEvaluatorTest extends TestCase
{
    use CurrentUserTrait;

    private const string NOW = '2026-12-20T10:00:00+00:00';

    public function testARightAnswerEarnsByItsLevelInSpirit(): void
    {
        foreach ([1 => 2, 2 => 4, 3 => 7, 4 => 12, 5 => 20] as $level => $amount) {
            $question = $this->answered($level, true);

            $gains = $this->evaluator(earnedThatDay: 0)->evaluate($question);

            self::assertCount(1, $gains);
            self::assertSame([StatRegistry::SPIRIT, $amount], [$gains[0]->stat, $gains[0]->amount]);
            self::assertSame($question, $gains[0]->arithmeticQuestion);
            self::assertSame($question->session->owner, $gains[0]->owner);
            self::assertSame($question->answeredAt, $gains[0]->earnedAt);
        }
    }

    public function testAWrongAnswerEarnsNothing(): void
    {
        self::assertSame([], $this->evaluator(earnedThatDay: 0)->evaluate($this->answered(5, false)));
    }

    /** 995 earned already: the answer that reaches the ceiling earns what is left below it. */
    public function testTheAnswerReachingTheCeilingEarnsWhatIsLeft(): void
    {
        $gains = $this->evaluator(earnedThatDay: 995)->evaluate($this->answered(5, true));

        self::assertSame(5, $gains[0]->amount);
    }

    public function testPastTheCeilingAnAnswerEarnsNothing(): void
    {
        self::assertSame([], $this->evaluator(earnedThatDay: 1000)->evaluate($this->answered(1, true)));
    }

    /** The day it is answered on, in Paris: 23:30 UTC on 19 December is 20 December there. */
    public function testItCountsTheDayTheAnswerFallsOnInParis(): void
    {
        $provider = $this->createMock(ExperienceGainProviderGateway::class);
        $provider->expects(self::once())->method('sumArithmeticForOwnerBetween')->with(
            self::anything(),
            new DateTimeImmutable('2026-12-19T23:00:00+00:00'),
            new DateTimeImmutable('2026-12-20T23:00:00+00:00'),
        )->willReturn(0);
        $question = $this->answered(1, true);
        $question->answeredAt = new DateTimeImmutable('2026-12-19T23:30:00+00:00');

        $this->evaluator(provider: $provider)->evaluate($question);
    }

    private function evaluator(int $earnedThatDay = 0, ?ExperienceGainProviderGateway $provider = null): ArithmeticXpEvaluator
    {
        if (null === $provider) {
            $provider = $this->createStub(ExperienceGainProviderGateway::class);
            $provider->method('sumArithmeticForOwnerBetween')->willReturn($earnedThatDay);
        }

        return new ArithmeticXpEvaluator(
            new ExperienceGainDataModelFactory(),
            $provider,
            new DayClock(new MockClock(new DateTimeImmutable(self::NOW)), 'Europe/Paris'),
        );
    }

    private function answered(int $level, bool $isRight): ArithmeticQuestionDataModel
    {
        $session = new ArithmeticSessionDataModel();
        $session->owner = $this->anyCurrentUser();
        $session->level = $level;
        $session->startedAt = new DateTimeImmutable(self::NOW);

        $question = new ArithmeticQuestionDataModel();
        $question->session = $session;
        $question->expression = '2 + 2';
        $question->answerInTenths = 40;
        $question->givenAnswerInTenths = true === $isRight ? 40 : 50;
        $question->isRight = $isRight;
        $question->askedAt = new DateTimeImmutable(self::NOW);
        $question->answeredAt = new DateTimeImmutable(self::NOW);

        return $question;
    }
}
