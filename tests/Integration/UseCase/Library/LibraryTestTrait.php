<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Fixtures\User\UserFixtures;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

/** Reaching the seeded accounts, books and readings of the library tests by their fixture reference. */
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

    private function readingId(string $reference): int
    {
        return $this->getReference($reference, ReadingDataModel::class)->id ?? throw new LogicException('The reading was not seeded.');
    }

    /** Re-read through the gateway, the unit of work cleared: what was really persisted. */
    private function reread(int $readingId): ?ReadingDataModel
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ReadingProviderGateway::class)->findOneById($readingId);
    }
}
