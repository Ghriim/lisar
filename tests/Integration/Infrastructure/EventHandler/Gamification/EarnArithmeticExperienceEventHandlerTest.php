<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Event\Arithmetic\ArithmeticQuestionUpdatedEvent;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Input\Arithmetic\CreateArithmeticSessionDataInput;
use App\Domain\DTO\Input\Arithmetic\UpdateArithmeticQuestionDataInput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticSessionDataOutput;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Domain\Gateway\Provider\Arithmetic\ArithmeticQuestionProviderGateway;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Fixtures\Arithmetic\ArithmeticFixtures;
use App\Fixtures\User\UserFixtures;
use App\Infrastructure\EventHandler\Gamification\EarnArithmeticExperienceEventHandler;
use App\Tests\Integration\Infrastructure\EventHandler\EventHandlerTestTrait;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Arithmetic\CreateArithmeticSessionUseCase;
use App\UseCase\Arithmetic\UpdateArithmeticQuestionUseCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** A right answer at level 2 earns 4 to Esprit; mental arithmetic earns 1 000 a day at most. */
final class EarnArithmeticExperienceEventHandlerTest extends KernelTestCase
{
    use EventHandlerTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private int $aliceId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadFixtures(ArithmeticFixtures::class);
        $this->aliceId = $this->getReference(UserFixtures::ALICE, UserDataModel::class)->id ?? throw new LogicException('No id.');
    }

    public function testARightAnswerEarnsByItsLevelInSpirit(): void
    {
        $this->handle($this->eventRaisedBy(ArithmeticQuestionUpdatedEvent::class, fn () => $this->answer(true)));

        self::assertSame([StatRegistry::SPIRIT => 4], $this->experience());
    }

    public function testAWrongAnswerEarnsNothing(): void
    {
        $event = $this->eventRaisedBy(ArithmeticQuestionUpdatedEvent::class, fn () => $this->answer(false));

        $this->assertQueryCountAtMost(fn () => $event, fn (EventInterface $event) => $this->handle($event), max: 0);
        self::assertSame([], $this->experience());
    }

    /** 998 earned today already: the answer earns the 2 left. */
    public function testTheDaysCeilingHoldsWhatAnAnswerEarns(): void
    {
        $this->earnedToday(998);

        $this->handle($this->eventRaisedBy(ArithmeticQuestionUpdatedEvent::class, fn () => $this->answer(true)));

        self::assertSame([StatRegistry::SPIRIT => 1000], $this->experience());
    }

    public function testEarningStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(ArithmeticQuestionUpdatedEvent::class, fn () => $this->answer(true)),
            fn (EventInterface $event) => $this->handle($event),
            // What today earned, then one INSERT.
            max: 2,
        );
    }

    private function handler(): EarnArithmeticExperienceEventHandler
    {
        return self::getContainer()->get(EarnArithmeticExperienceEventHandler::class);
    }

    /** Starts a session at level 2 and answers its first calculation, right or wrong. */
    private function answer(bool $right): ArithmeticSessionDataOutput
    {
        $alice = $this->currentUser($this->aliceId);
        $questionId = self::getContainer()->get(CreateArithmeticSessionUseCase::class)->execute($alice, new CreateArithmeticSessionDataInput(2))->question?->id ?? 0;
        $result = (self::getContainer()->get(ArithmeticQuestionProviderGateway::class)->findOneById($questionId)?->answerInTenths ?? 0) / 10;

        return self::getContainer()->get(UpdateArithmeticQuestionUseCase::class)->execute($alice, $questionId, new UpdateArithmeticQuestionDataInput(true === $right ? $result : $result + 1));
    }

    /** Some experience from mental arithmetic, earned a moment ago — on a calculation of Alice's seeded session. */
    private function earnedToday(int $amount): void
    {
        $session = $this->getReference(ArithmeticFixtures::ALICE_LEVEL_1, ArithmeticSessionDataModel::class);
        $question = self::getContainer()->get(EntityManagerInterface::class)->getRepository(ArithmeticQuestionDataModel::class)->findOneBy(['session' => $session]);

        $gain = new ExperienceGainDataModel();
        $gain->owner = $this->getReference(UserFixtures::ALICE, UserDataModel::class);
        $gain->stat = StatRegistry::SPIRIT;
        $gain->amount = $amount;
        $gain->earnedAt = new DateTimeImmutable('-1 minute');
        $gain->arithmeticQuestion = $question;
        self::getContainer()->get(ExperienceGainPersisterGateway::class)->create($gain);
    }

    /** @return array<string, int> */
    private function experience(): array
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ExperienceGainProviderGateway::class)->sumByStatForOwner($this->currentUser($this->aliceId));
    }
}
