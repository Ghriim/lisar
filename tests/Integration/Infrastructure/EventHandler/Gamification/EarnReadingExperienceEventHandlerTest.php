<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\DTO\Input\Library\AbandonReadingDataInput;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\DTO\Input\Library\UpdateReadingPositionDataInput;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Fixtures\Library\ReadingFixtures;
use App\Fixtures\User\UserFixtures;
use App\Infrastructure\EventHandler\Gamification\EarnReadingExperienceEventHandler;
use App\Tests\Integration\Infrastructure\EventHandler\EventHandlerTestTrait;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\AbandonReadingUseCase;
use App\UseCase\Library\CreateReadingUseCase;
use App\UseCase\Library\DeleteReadingUseCase;
use App\UseCase\Library\DeleteUserBookUseCase;
use App\UseCase\Library\FinishReadingUseCase;
use App\UseCase\Library\ReopenReadingUseCase;
use App\UseCase\Library\UpdateReadingPositionUseCase;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A reading ended earns 10 per page read to Intelligence, and read to the end 100 to Volonté:
 * Alice's Dune, 712 pages, is « En cours » at page 120.
 */
final class EarnReadingExperienceEventHandlerTest extends KernelTestCase
{
    use EventHandlerTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private int $aliceId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadFixtures(ReadingFixtures::class);
        $this->aliceId = $this->getReference(UserFixtures::ALICE, UserDataModel::class)->id ?? throw new LogicException('No id.');
    }

    public function testAReadingReadEarnsEveryPageAndTheFinishingBonus(): void
    {
        $this->handle($this->eventRaisedBy(ReadingUpdatedEvent::class, fn () => $this->finish()));

        self::assertSame([StatRegistry::INTELLIGENCE => 7120, StatRegistry::WILLPOWER => 100], $this->experience());
    }

    public function testAReadingAbandonedEarnsThePagesUpToWhereItStopped(): void
    {
        $this->handle($this->eventRaisedBy(ReadingUpdatedEvent::class, fn () => $this->abandon(300)));

        self::assertSame([StatRegistry::INTELLIGENCE => 3000], $this->experience());
    }

    public function testCorrectingTheStoppingPageEarnsByTheNewPage(): void
    {
        $this->withHandlers(fn () => $this->abandon(300));

        $this->handle($this->eventRaisedBy(ReadingUpdatedEvent::class, fn () => $this->abandon(100)));

        self::assertSame([StatRegistry::INTELLIGENCE => 1000], $this->experience());
    }

    public function testReopeningTakesBackWhatItEarned(): void
    {
        $this->withHandlers(fn () => $this->finish());

        $this->handle($this->eventRaisedBy(ReadingUpdatedEvent::class, fn () => $this->call(ReopenReadingUseCase::class)));

        self::assertSame([], $this->experience());
    }

    /** Finished again once reopened, it earns again — once. */
    public function testFinishingAgainEarnsOnce(): void
    {
        $this->withHandlers(fn () => $this->finish());
        $this->withHandlers(fn () => $this->call(ReopenReadingUseCase::class));
        $this->withHandlers(fn () => $this->finish());

        self::assertSame([StatRegistry::INTELLIGENCE => 7120, StatRegistry::WILLPOWER => 100], $this->experience());
    }

    public function testMovingThePageMovesNothing(): void
    {
        $event = $this->eventRaisedBy(ReadingUpdatedEvent::class, fn () => self::getContainer()->get(UpdateReadingPositionUseCase::class)->execute(
            $this->currentUser($this->aliceId),
            $this->readingId(),
            new UpdateReadingPositionDataInput(200),
        ));

        $this->assertQueryCountAtMost(fn () => $event, fn (EventInterface $event) => $this->handle($event), max: 0);
        self::assertSame([], $this->experience());
    }

    /** Unlike a task's, a reading's experience goes with it: it could be reopened at any time. */
    public function testDeletingTakesBackWhatItEarned(): void
    {
        $this->withHandlers(fn () => $this->finish());

        // Read again: the finished reading is no longer the book's only one.
        self::getContainer()->get(CreateReadingUseCase::class)->execute($this->currentUser($this->aliceId), $this->userBookId(), new CreateReadingDataInput(ReadingStatusRegistry::TO_READ));

        $this->withHandlers(fn () => self::getContainer()->get(DeleteReadingUseCase::class)->execute($this->currentUser($this->aliceId), $this->readingId()));

        self::assertSame([], $this->experience());
    }

    /** The book out of the library, its readings go, and what they earned with them. */
    public function testTakingTheBookOutTakesBackWhatItsReadingsEarned(): void
    {
        $this->withHandlers(fn () => $this->finish());

        self::getContainer()->get(DeleteUserBookUseCase::class)->execute($this->currentUser($this->aliceId), $this->userBookId());

        self::assertSame([], $this->experience());
    }

    public function testEarningStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(ReadingUpdatedEvent::class, fn () => $this->finish()),
            fn (EventInterface $event) => $this->handle($event),
            // Two INSERTs: Intelligence, Volonté.
            max: 2,
        );
    }

    public function testCorrectingStaysWithinItsQueryBudget(): void
    {
        $this->withHandlers(fn () => $this->abandon(300));

        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(ReadingUpdatedEvent::class, fn () => $this->abandon(100)),
            fn (EventInterface $event) => $this->handle($event),
            // One DELETE, one INSERT.
            max: 2,
        );
    }

    private function handler(): EarnReadingExperienceEventHandler
    {
        return self::getContainer()->get(EarnReadingExperienceEventHandler::class);
    }

    private function readingId(): int
    {
        return $this->getReference(ReadingFixtures::ALICE_READING, ReadingDataModel::class)->id ?? throw new LogicException('No id.');
    }

    private function userBookId(): int
    {
        return $this->getReference(ReadingFixtures::ALICE_DUNE, UserBookDataModel::class)->id ?? throw new LogicException('No id.');
    }

    private function finish(): void
    {
        $this->call(FinishReadingUseCase::class);
    }

    private function abandon(int $page): void
    {
        self::getContainer()->get(AbandonReadingUseCase::class)->execute($this->currentUser($this->aliceId), $this->readingId(), new AbandonReadingDataInput($page));
    }

    /** @param class-string<FinishReadingUseCase|ReopenReadingUseCase> $useCase */
    private function call(string $useCase): void
    {
        self::getContainer()->get($useCase)->execute($this->currentUser($this->aliceId), $this->readingId());
    }

    /** @return array<string, int> */
    private function experience(): array
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ExperienceGainProviderGateway::class)->sumByStatForOwner($this->currentUser($this->aliceId));
    }
}
