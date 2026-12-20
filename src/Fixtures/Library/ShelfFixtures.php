<?php

declare(strict_types=1);

namespace App\Fixtures\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Factory\DataModelFactory\Library\ShelfDataModelFactory;
use App\Domain\Gateway\Persister\Library\ShelfPersisterGateway;
use App\Domain\Gateway\Persister\Library\UserBookPersisterGateway;
use App\Fixtures\User\UserFixtures;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Alice's shelves: « Classiques » holds L'Étranger and Ulysse, « Vacances 2027 » holds Sapiens, Le
 * Bruit des pages — wanted, not had yet — and L'Étranger again, which is on two; « Prêtés » holds
 * nothing.
 * Bob's « Jeunesse » holds Le Petit Prince, and is nobody else's business.
 */
final class ShelfFixtures extends Fixture implements DependentFixtureInterface
{
    public const string ALICE_CLASSICS = 'shelf-alice-classics';
    public const string ALICE_HOLIDAYS = 'shelf-alice-holidays';
    public const string ALICE_LENT = 'shelf-alice-lent';
    public const string BOB_YOUTH = 'shelf-bob-youth';

    /** Each shelf, its owner, and the library books on it. */
    private const array SHELVES = [
        self::ALICE_CLASSICS => [UserFixtures::ALICE, 'Classiques', [ReadingFixtures::ALICE_THE_STRANGER, ReadingFixtures::ALICE_ULYSSES]],
        self::ALICE_HOLIDAYS => [UserFixtures::ALICE, 'Vacances 2027', [ReadingFixtures::ALICE_SAPIENS, ReadingFixtures::ALICE_THE_SOUND_OF_PAGES, ReadingFixtures::ALICE_THE_STRANGER]],
        self::ALICE_LENT => [UserFixtures::ALICE, 'Prêtés', []],
        self::BOB_YOUTH => [UserFixtures::BOB_DEACTIVATED, 'Jeunesse', [ReadingFixtures::BOB_THE_LITTLE_PRINCE]],
    ];

    public function __construct(
        private readonly ShelfDataModelFactory $shelfDataModelFactory,
        private readonly ShelfPersisterGateway $shelfPersisterGateway,
        private readonly UserBookPersisterGateway $userBookPersisterGateway,
    ) {
    }

    /** @return list<class-string<Fixture>> */
    public function getDependencies(): array
    {
        return [UserFixtures::class, ReadingFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::SHELVES as $reference => [$ownerReference, $name, $userBookReferences]) {
            $shelf = $this->shelfPersisterGateway->create($this->shelfDataModelFactory->build($this->getReference($ownerReference, UserDataModel::class), $name));
            $this->addReference($reference, $shelf);

            foreach ($userBookReferences as $userBookReference) {
                $userBook = $this->getReference($userBookReference, UserBookDataModel::class);
                $userBook->shelves->add($shelf);
                $this->userBookPersisterGateway->update($userBook);
            }
        }
    }
}
