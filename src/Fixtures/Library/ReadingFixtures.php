<?php

declare(strict_types=1);

namespace App\Fixtures\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Fixtures\User\UserFixtures;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Alice's library, one reading in each status: Dune « En cours » at page 120, Sapiens « À lire »,
 * L'Étranger « Lu », Ulysse « Abandonné » at page 150. Bob reads Le Petit Prince, which is
 * nobody else's business.
 *
 * Created as they stand, as the task fixtures are: the ended ones earned nothing here — the
 * experience gains are the gamification fixtures' to set.
 */
final class ReadingFixtures extends Fixture implements DependentFixtureInterface
{
    public const string ALICE_READING = 'reading-alice-reading';
    public const string ALICE_TO_READ = 'reading-alice-to-read';
    public const string ALICE_READ = 'reading-alice-read';
    public const string ALICE_ABANDONED = 'reading-alice-abandoned';
    public const string BOB_READING = 'reading-bob-reading';

    public function __construct(
        private readonly ReadingPersisterGateway $readingPersisterGateway,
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

        $this->addReference(self::ALICE_READING, $this->create(
            $alice,
            BookFixtures::DUNE,
            ReadingStatusRegistry::READING,
            currentPage: 120,
            startedAt: new DateTimeImmutable('2026-11-20 21:00:00'),
        ));
        $this->addReference(self::ALICE_TO_READ, $this->create($alice, BookFixtures::SAPIENS, ReadingStatusRegistry::TO_READ));
        $this->addReference(self::ALICE_READ, $this->create(
            $alice,
            BookFixtures::THE_STRANGER,
            ReadingStatusRegistry::READ,
            currentPage: 186,
            startedAt: new DateTimeImmutable('2026-10-01 20:00:00'),
            endedAt: new DateTimeImmutable('2026-10-05 22:30:00'),
        ));
        $this->addReference(self::ALICE_ABANDONED, $this->create(
            $alice,
            BookFixtures::ULYSSES,
            ReadingStatusRegistry::ABANDONED,
            currentPage: 150,
            stoppedAtPage: 150,
            startedAt: new DateTimeImmutable('2026-08-10 20:00:00'),
            endedAt: new DateTimeImmutable('2026-09-02 21:00:00'),
        ));
        $this->addReference(self::BOB_READING, $this->create(
            $bob,
            BookFixtures::THE_LITTLE_PRINCE,
            ReadingStatusRegistry::READING,
            startedAt: new DateTimeImmutable('2026-11-01 20:00:00'),
        ));
    }

    private function create(
        UserDataModel $owner,
        string $bookReference,
        string $status,
        ?int $currentPage = null,
        ?int $stoppedAtPage = null,
        ?DateTimeImmutable $startedAt = null,
        ?DateTimeImmutable $endedAt = null,
    ): ReadingDataModel {
        $reading = new ReadingDataModel();
        $reading->owner = $owner;
        $reading->book = $this->getReference($bookReference, BookDataModel::class);
        $reading->status = $status;
        $reading->currentPage = $currentPage;
        $reading->stoppedAtPage = $stoppedAtPage;
        $reading->startedAt = $startedAt;
        $reading->endedAt = $endedAt;

        return $this->readingPersisterGateway->create($reading);
    }
}
