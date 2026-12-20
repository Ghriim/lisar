<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\EventHandler\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Library\UserBookCreatedEvent;
use App\Domain\DTO\Event\Library\UserBookDeletedEvent;
use App\Domain\DTO\Event\Library\UserBookUpdatedEvent;
use App\Domain\DTO\Input\Library\CreateUserBookDataInput;
use App\Domain\DTO\Input\Library\UpdateUserBookDataInput;
use App\Domain\Gateway\Provider\Library\BookProviderGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Fixtures\Library\BookFixtures;
use App\Fixtures\Library\ReadingFixtures;
use App\Fixtures\User\UserFixtures;
use App\Infrastructure\EventHandler\Library\RefreshBookRatingEventHandler;
use App\Tests\Integration\Infrastructure\EventHandler\EventHandlerTestTrait;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\CreateUserBookUseCase;
use App\UseCase\Library\DeleteUserBookUseCase;
use App\UseCase\Library\UpdateUserBookUseCase;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A book's community rating follows its readers' ratings. L'Étranger is rated 9 by Alice and 6 by
 * Bob — 7.5 of 2, the handlers having run on the fixtures; Dune, in Alice's library, is not rated.
 */
final class RefreshBookRatingEventHandlerTest extends KernelTestCase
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

    public function testTheSeededRatingsGiveTheirAverage(): void
    {
        self::assertSame([7.5, 2], $this->ratingOf(BookFixtures::THE_STRANGER));
        self::assertSame([null, 0], $this->ratingOf(BookFixtures::DUNE));
    }

    public function testRatingABookGivesItsCommunityRating(): void
    {
        $this->handle($this->eventRaisedBy(UserBookUpdatedEvent::class, fn () => $this->rate(ReadingFixtures::ALICE_DUNE, BookFixtures::DUNE_LAFFONT, 8)));

        self::assertSame([8.0, 1], $this->ratingOf(BookFixtures::DUNE));
    }

    public function testItAveragesEveryReadersRating(): void
    {
        $this->handle($this->eventRaisedBy(UserBookUpdatedEvent::class, fn () => $this->rate(ReadingFixtures::ALICE_THE_STRANGER, BookFixtures::THE_STRANGER_FOLIO, 8)));

        // Alice's 8, Bob's 6.
        self::assertSame([7.0, 2], $this->ratingOf(BookFixtures::THE_STRANGER));
    }

    public function testTakingBackARatingLeavesTheOthers(): void
    {
        $this->handle($this->eventRaisedBy(UserBookUpdatedEvent::class, fn () => $this->rate(ReadingFixtures::ALICE_THE_STRANGER, BookFixtures::THE_STRANGER_FOLIO, null)));

        self::assertSame([6.0, 1], $this->ratingOf(BookFixtures::THE_STRANGER));
    }

    public function testTheBookOutOfALibraryTakesItsRatingWithIt(): void
    {
        $this->handle($this->eventRaisedBy(UserBookDeletedEvent::class, fn () => self::getContainer()->get(DeleteUserBookUseCase::class)->execute(
            $this->currentUser($this->aliceId),
            $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER),
        )));

        self::assertSame([6.0, 1], $this->ratingOf(BookFixtures::THE_STRANGER));
    }

    public function testTheLastRatingTakenBackLeavesNone(): void
    {
        $this->handle($this->eventRaisedBy(UserBookUpdatedEvent::class, fn () => $this->rate(ReadingFixtures::ALICE_DUNE, BookFixtures::DUNE_LAFFONT, 8)));
        $this->handle($this->eventRaisedBy(UserBookUpdatedEvent::class, fn () => $this->rate(ReadingFixtures::ALICE_DUNE, BookFixtures::DUNE_LAFFONT, null)));

        self::assertSame([null, 0], $this->ratingOf(BookFixtures::DUNE));
    }

    /** A write that moves no rating — the edition, the review, a book added unrated — asks nothing. */
    public function testAWriteThatMovesNoRatingMovesNothing(): void
    {
        $updated = $this->eventRaisedBy(UserBookUpdatedEvent::class, fn () => self::getContainer()->get(UpdateUserBookUseCase::class)->execute(
            $this->currentUser($this->aliceId),
            $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER),
            new UpdateUserBookDataInput($this->editionId(BookFixtures::THE_STRANGER_BLANCHE), 9, 'Relu.'),
        ));
        $this->assertQueryCountAtMost(fn () => $updated, fn (EventInterface $event) => $this->handle($event), max: 0);

        $created = $this->eventRaisedBy(UserBookCreatedEvent::class, fn () => self::getContainer()->get(CreateUserBookUseCase::class)->execute(
            $this->currentUser($this->aliceId),
            new CreateUserBookDataInput($this->bookId(BookFixtures::CLEAN_CODE), $this->editionId(BookFixtures::CLEAN_CODE_PEARSON), ReadingStatusRegistry::TO_READ),
        ));
        $this->assertQueryCountAtMost(fn () => $created, fn (EventInterface $event) => $this->handle($event), max: 0);

        self::assertSame([7.5, 2], $this->ratingOf(BookFixtures::THE_STRANGER));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(UserBookUpdatedEvent::class, fn () => $this->rate(ReadingFixtures::ALICE_THE_STRANGER, BookFixtures::THE_STRANGER_FOLIO, 8)),
            fn (EventInterface $event) => $this->handle($event),
            // The book's ratings, then its UPDATE.
            max: 2,
        );
    }

    private function handler(): RefreshBookRatingEventHandler
    {
        return self::getContainer()->get(RefreshBookRatingEventHandler::class);
    }

    private function rate(string $userBookReference, string $editionReference, ?int $rating): void
    {
        self::getContainer()->get(UpdateUserBookUseCase::class)->execute(
            $this->currentUser($this->aliceId),
            $this->userBookId($userBookReference),
            new UpdateUserBookDataInput($this->editionId($editionReference), $rating),
        );
    }

    /** @return array{?float, int} */
    private function ratingOf(string $bookReference): array
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        $book = self::getContainer()->get(BookProviderGateway::class)->findOneById($this->bookId($bookReference)) ?? throw new LogicException('No book.');

        return [$book->ratingAverage, $book->ratingCount];
    }

    private function bookId(string $reference): int
    {
        return $this->getReference($reference, BookDataModel::class)->id ?? throw new LogicException('No id.');
    }

    private function editionId(string $reference): int
    {
        return $this->getReference($reference, EditionDataModel::class)->id ?? throw new LogicException('No id.');
    }

    private function userBookId(string $reference): int
    {
        return $this->getReference($reference, UserBookDataModel::class)->id ?? throw new LogicException('No id.');
    }
}
