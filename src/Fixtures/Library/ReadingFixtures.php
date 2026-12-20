<?php

declare(strict_types=1);

namespace App\Fixtures\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Persister\Library\UserBookPersisterGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Fixtures\User\UserFixtures;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Alice's library, a book in each status: Dune « En cours » at page 120, Sapiens « À lire »,
 * L'Étranger « Lu » twice — rated and reviewed —, Ulysse « Abandonné » at page 150; and De bons
 * présages heard in audio, « En cours » at 4 hours; and Le Bruit des pages wanted in audio, « Envie ». Bob reads Le Petit Prince, which is nobody
 * else's business.
 *
 * Created as they stand, as the task fixtures are: the ended readings earned nothing here — the
 * experience gains are the gamification fixtures' to set.
 */
final class ReadingFixtures extends Fixture implements DependentFixtureInterface
{
    public const string ALICE_DUNE = 'user-book-alice-dune';
    public const string ALICE_SAPIENS = 'user-book-alice-sapiens';
    public const string ALICE_THE_STRANGER = 'user-book-alice-the-stranger';
    public const string ALICE_ULYSSES = 'user-book-alice-ulysses';
    public const string ALICE_GOOD_OMENS = 'user-book-alice-good-omens';
    public const string ALICE_THE_SOUND_OF_PAGES = 'user-book-alice-the-sound-of-pages';
    public const string BOB_THE_LITTLE_PRINCE = 'user-book-bob-the-little-prince';
    public const string BOB_THE_STRANGER = 'user-book-bob-the-stranger';

    public const string ALICE_READING = 'reading-alice-reading';
    public const string ALICE_TO_READ = 'reading-alice-to-read';
    public const string ALICE_READ = 'reading-alice-read';
    public const string ALICE_READ_BEFORE = 'reading-alice-read-before';
    public const string ALICE_ABANDONED = 'reading-alice-abandoned';
    public const string ALICE_LISTENING = 'reading-alice-listening';
    public const string ALICE_READ_ON_PAPER = 'reading-alice-read-on-paper';
    public const string ALICE_WISHLIST = 'reading-alice-wishlist';
    public const string BOB_READING = 'reading-bob-reading';

    public function __construct(
        private readonly UserBookPersisterGateway $userBookPersisterGateway,
    ) {
    }

    /** @return list<class-string<Fixture>> */
    public function getDependencies(): array
    {
        return [UserFixtures::class, BookFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $alice = $this->getReference(UserFixtures::ALICE, UserDataModel::class);
        $bob = $this->getReference(UserFixtures::BOB_DEACTIVATED, UserDataModel::class);

        $dune = $this->userBook($alice, BookFixtures::DUNE);
        $this->addReference(self::ALICE_READING, $this->reading($dune, BookFixtures::DUNE_LAFFONT, ReadingStatusRegistry::READING, currentPosition: 120, startedAt: new DateTimeImmutable('2026-11-20 21:00:00')));
        $this->create(self::ALICE_DUNE, $dune);

        $sapiens = $this->userBook($alice, BookFixtures::SAPIENS);
        $this->addReference(self::ALICE_TO_READ, $this->reading($sapiens, BookFixtures::SAPIENS_ALBIN_MICHEL, ReadingStatusRegistry::TO_READ));
        $this->create(self::ALICE_SAPIENS, $sapiens);

        $theStranger = $this->userBook($alice, BookFixtures::THE_STRANGER, 9, 'Sec, lumineux, et cette dernière page.');
        $this->addReference(self::ALICE_READ_BEFORE, $this->reading($theStranger, BookFixtures::THE_STRANGER_FOLIO, ReadingStatusRegistry::READ,
            currentPosition: 186,
            startedAt: new DateTimeImmutable('2024-07-01 20:00:00'),
            endedAt: new DateTimeImmutable('2024-07-04 22:00:00'),
        ));
        $this->addReference(self::ALICE_READ, $this->reading($theStranger, BookFixtures::THE_STRANGER_FOLIO, ReadingStatusRegistry::READ,
            currentPosition: 186,
            startedAt: new DateTimeImmutable('2026-10-01 20:00:00'),
            endedAt: new DateTimeImmutable('2026-10-05 22:30:00'),
        ));
        $this->create(self::ALICE_THE_STRANGER, $theStranger);

        $ulysses = $this->userBook($alice, BookFixtures::ULYSSES, 4);
        $this->addReference(self::ALICE_ABANDONED, $this->reading($ulysses, BookFixtures::ULYSSES_GALLIMARD, ReadingStatusRegistry::ABANDONED,
            currentPosition: 150,
            stoppedAtPosition: 150,
            startedAt: new DateTimeImmutable('2026-08-10 20:00:00'),
            endedAt: new DateTimeImmutable('2026-09-02 21:00:00'),
        ));
        $this->create(self::ALICE_ULYSSES, $ulysses);

        $goodOmens = $this->userBook($alice, BookFixtures::GOOD_OMENS);
        // Read on paper first, listened to now: two editions of one book, each with its reading.
        $this->addReference(self::ALICE_READ_ON_PAPER, $this->reading($goodOmens, BookFixtures::GOOD_OMENS_JAI_LU, ReadingStatusRegistry::READ,
            currentPosition: 416,
            startedAt: new DateTimeImmutable('2025-03-02 20:00:00'),
            endedAt: new DateTimeImmutable('2025-03-20 22:00:00'),
        ));
        $this->addReference(self::ALICE_LISTENING, $this->reading($goodOmens, BookFixtures::GOOD_OMENS_AUDIO, ReadingStatusRegistry::READING, currentPosition: 240, startedAt: new DateTimeImmutable('2026-12-10 08:00:00')));
        $this->create(self::ALICE_GOOD_OMENS, $goodOmens);

        $theSoundOfPages = $this->userBook($alice, BookFixtures::THE_SOUND_OF_PAGES);
        $this->addReference(self::ALICE_WISHLIST, $this->reading($theSoundOfPages, BookFixtures::THE_SOUND_OF_PAGES_AUDIO, ReadingStatusRegistry::WISHLIST));
        $this->create(self::ALICE_THE_SOUND_OF_PAGES, $theSoundOfPages);

        $theLittlePrince = $this->userBook($bob, BookFixtures::THE_LITTLE_PRINCE);
        $this->addReference(self::BOB_READING, $this->reading($theLittlePrince, BookFixtures::THE_LITTLE_PRINCE_FOLIO, ReadingStatusRegistry::READING, startedAt: new DateTimeImmutable('2026-11-01 20:00:00')));
        $this->create(self::BOB_THE_LITTLE_PRINCE, $theLittlePrince);

        // Rated by Alice and Bob: L'Étranger's community rating is an average of two.
        $bobsTheStranger = $this->userBook($bob, BookFixtures::THE_STRANGER, 6);
        $this->reading($bobsTheStranger, BookFixtures::THE_STRANGER_BLANCHE, ReadingStatusRegistry::READ, startedAt: new DateTimeImmutable('2026-09-01 20:00:00'), endedAt: new DateTimeImmutable('2026-09-04 22:00:00'));
        $this->create(self::BOB_THE_STRANGER, $bobsTheStranger);
    }

    private function userBook(UserDataModel $owner, string $bookReference, ?int $rating = null, ?string $review = null): UserBookDataModel
    {
        $userBook = new UserBookDataModel();
        $userBook->owner = $owner;
        $userBook->book = $this->getReference($bookReference, BookDataModel::class);
        $userBook->rating = $rating;
        $userBook->review = $review;

        return $userBook;
    }

    private function reading(
        UserBookDataModel $userBook,
        string $editionReference,
        string $status,
        ?int $currentPosition = null,
        ?int $stoppedAtPosition = null,
        ?DateTimeImmutable $startedAt = null,
        ?DateTimeImmutable $endedAt = null,
    ): ReadingDataModel {
        $reading = new ReadingDataModel();
        $reading->userBook = $userBook;
        $reading->edition = $this->getReference($editionReference, EditionDataModel::class);
        $reading->status = $status;
        $reading->currentPosition = $currentPosition;
        $reading->stoppedAtPosition = $stoppedAtPosition;
        $reading->startedAt = $startedAt;
        $reading->endedAt = $endedAt;
        $userBook->readings->add($reading);

        return $reading;
    }

    private function create(string $reference, UserBookDataModel $userBook): void
    {
        $this->addReference($reference, $this->userBookPersisterGateway->create($userBook));
    }
}
