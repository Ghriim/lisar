<?php

declare(strict_types=1);

namespace App\Fixtures\Library;

use App\Domain\Factory\DataModelFactory\Library\BookDataModelFactory;
use App\Domain\Gateway\Persister\Library\BookPersisterGateway;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * The common book catalogue, until the third-party book API fills it: a handful of books, no
 * cover — the website draws a placeholder.
 */
final class BookFixtures extends Fixture
{
    public const string DUNE = 'book-dune';
    public const string SAPIENS = 'book-sapiens';
    public const string THE_STRANGER = 'book-the-stranger';
    public const string ULYSSES = 'book-ulysses';
    public const string THE_LITTLE_PRINCE = 'book-the-little-prince';
    public const string CLEAN_CODE = 'book-clean-code';

    /** @var array<string, array{string, string, int}> reference => [title, author, pages] */
    private const array BOOKS = [
        self::DUNE => ['Dune', 'Frank Herbert', 712],
        self::SAPIENS => ['Sapiens : Une brève histoire de l\'humanité', 'Yuval Noah Harari', 512],
        self::THE_STRANGER => ['L\'Étranger', 'Albert Camus', 186],
        self::ULYSSES => ['Ulysse', 'James Joyce', 1088],
        self::THE_LITTLE_PRINCE => ['Le Petit Prince', 'Antoine de Saint-Exupéry', 96],
        self::CLEAN_CODE => ['Clean Code', 'Robert C. Martin', 464],
    ];

    public function __construct(
        private readonly BookDataModelFactory $bookFactory,
        private readonly BookPersisterGateway $bookPersisterGateway,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::BOOKS as $reference => [$title, $author, $pages]) {
            $book = $this->bookFactory->build($title, $author, $pages);
            $this->bookPersisterGateway->create($book);
            $this->addReference($reference, $book);
        }
    }
}
