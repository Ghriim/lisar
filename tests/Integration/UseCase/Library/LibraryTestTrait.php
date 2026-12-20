<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Library\ReadingDataOutput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Gateway\Provider\Library\ShelfProviderGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Fixtures\User\UserFixtures;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

/** Reaching the seeded accounts, books, editions, library books, readings and shelves of the library tests by their fixture reference. */
trait LibraryTestTrait
{
    private function alice(): UserDataModel
    {
        return $this->currentUser($this->getReference(UserFixtures::ALICE, UserDataModel::class)->id ?? throw new LogicException('Alice was not seeded.'));
    }

    /** An active account with no library: someone else, for Alice's readings. */
    private function admin(): UserDataModel
    {
        return $this->currentUser($this->getReference(UserFixtures::ADMIN, UserDataModel::class)->id ?? throw new LogicException('The admin was not seeded.'));
    }

    private function bookId(string $reference): int
    {
        return $this->getReference($reference, BookDataModel::class)->id ?? throw new LogicException('The book was not seeded.');
    }

    private function editionId(string $reference): int
    {
        return $this->getReference($reference, EditionDataModel::class)->id ?? throw new LogicException('The edition was not seeded.');
    }

    private function userBookId(string $reference): int
    {
        return $this->getReference($reference, UserBookDataModel::class)->id ?? throw new LogicException('The library book was not seeded.');
    }

    private function readingId(string $reference): int
    {
        return $this->getReference($reference, ReadingDataModel::class)->id ?? throw new LogicException('The reading was not seeded.');
    }

    private function shelfId(string $reference): int
    {
        return $this->getReference($reference, ShelfDataModel::class)->id ?? throw new LogicException('The shelf was not seeded.');
    }

    /** Re-read through the gateway, the unit of work cleared: what was really persisted. */
    private function rereadShelf(int $shelfId): ?ShelfDataModel
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ShelfProviderGateway::class)->findOneById($shelfId);
    }

    /**
     * The names of the shelves a library book is on, re-read.
     *
     * @return list<string>
     */
    private function shelvesOf(int $userBookId): array
    {
        return array_values(array_map(static fn (ShelfDataModel $shelf): string => $shelf->name, $this->rereadUserBook($userBookId)?->shelves->toArray() ?? []));
    }

    /** The reading a library book shows first: the latest. */
    private function latestReading(UserBookDataOutput $userBook): ReadingDataOutput
    {
        return $userBook->readings[0] ?? throw new LogicException('A library book without a reading.');
    }

    /** Re-read through the gateway, the unit of work cleared: what was really persisted. */
    private function rereadUserBook(int $userBookId): ?UserBookDataModel
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(UserBookProviderGateway::class)->findOneById($userBookId);
    }

    /** Re-read through the gateway, the unit of work cleared: what was really persisted. */
    private function reread(int $readingId): ?ReadingDataModel
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ReadingProviderGateway::class)->findOneById($readingId);
    }
}
