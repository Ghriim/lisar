<?php

declare(strict_types=1);

namespace App\Fixtures\Library;

use App\Domain\DTO\DataModel\Library\AuthorDataModel;
use App\Domain\DTO\DataModel\Library\NarratorDataModel;
use App\Domain\DTO\DataModel\Library\PublisherDataModel;
use App\Domain\Factory\DataModelFactory\Library\BookDataModelFactory;
use App\Domain\Gateway\Persister\Library\AuthorPersisterGateway;
use App\Domain\Gateway\Persister\Library\BookPersisterGateway;
use App\Domain\Gateway\Persister\Library\NarratorPersisterGateway;
use App\Domain\Gateway\Persister\Library\PublisherPersisterGateway;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * The common book catalogue, until the third-party book API fills it: a handful of books, one of
 * them by two authors, two of them in two print editions, two heard in audio — one read by two
 * narrators —, one heard only, with no print edition; no cover — the website draws a placeholder.
 * The ISBNs and ASINs are made up, the ISBNs' check digit right, and so are the narrators.
 */
final class BookFixtures extends Fixture
{
    public const string DUNE = 'book-dune';
    public const string SAPIENS = 'book-sapiens';
    public const string THE_STRANGER = 'book-the-stranger';
    public const string ULYSSES = 'book-ulysses';
    public const string THE_LITTLE_PRINCE = 'book-the-little-prince';
    public const string CLEAN_CODE = 'book-clean-code';
    public const string GOOD_OMENS = 'book-good-omens';
    public const string THE_SOUND_OF_PAGES = 'book-the-sound-of-pages';

    public const string DUNE_LAFFONT = 'edition-dune-laffont';
    public const string DUNE_POCKET = 'edition-dune-pocket';
    public const string SAPIENS_ALBIN_MICHEL = 'edition-sapiens-albin-michel';
    public const string THE_STRANGER_FOLIO = 'edition-the-stranger-folio';
    public const string THE_STRANGER_BLANCHE = 'edition-the-stranger-blanche';
    public const string ULYSSES_GALLIMARD = 'edition-ulysses-gallimard';
    public const string THE_LITTLE_PRINCE_FOLIO = 'edition-the-little-prince-folio';
    public const string CLEAN_CODE_PEARSON = 'edition-clean-code-pearson';
    public const string GOOD_OMENS_JAI_LU = 'edition-good-omens-jai-lu';

    public const string DUNE_AUDIO = 'edition-dune-audio';
    public const string GOOD_OMENS_AUDIO = 'edition-good-omens-audio';
    public const string THE_SOUND_OF_PAGES_AUDIO = 'edition-the-sound-of-pages-audio';

    private const string ROBERT_LAFFONT = 'Robert Laffont';
    private const string AUDIOLIB = 'Audiolib';
    private const string POCKET = 'Pocket';
    private const string ALBIN_MICHEL = 'Albin Michel';
    private const string GALLIMARD = 'Gallimard';
    private const string PEARSON = 'Pearson';
    private const string JAI_LU = 'J\'ai lu';

    /** @var array<string, array{string, list<string>}> reference => [title, authors in order] */
    private const array BOOKS = [
        self::DUNE => ['Dune', ['Frank Herbert']],
        self::SAPIENS => ['Sapiens : Une brève histoire de l\'humanité', ['Yuval Noah Harari']],
        self::THE_STRANGER => ['L\'Étranger', ['Albert Camus']],
        self::ULYSSES => ['Ulysse', ['James Joyce']],
        self::THE_LITTLE_PRINCE => ['Le Petit Prince', ['Antoine de Saint-Exupéry']],
        self::CLEAN_CODE => ['Clean Code', ['Robert C. Martin']],
        self::GOOD_OMENS => ['De bons présages', ['Terry Pratchett', 'Neil Gaiman']],
        self::THE_SOUND_OF_PAGES => ['Le Bruit des pages', ['Lise Marron']],
    ];

    /** @var array<string, array{string, string, string, int}> reference => [book, publisher, ISBN, pages] */
    private const array EDITIONS = [
        self::DUNE_LAFFONT => [self::DUNE, self::ROBERT_LAFFONT, '9782221030103', 712],
        self::DUNE_POCKET => [self::DUNE, self::POCKET, '9782266185202', 928],
        self::SAPIENS_ALBIN_MICHEL => [self::SAPIENS, self::ALBIN_MICHEL, '9782226335500', 512],
        self::THE_STRANGER_FOLIO => [self::THE_STRANGER, self::GALLIMARD, '9782070360024', 186],
        self::THE_STRANGER_BLANCHE => [self::THE_STRANGER, self::GALLIMARD, '9782070211500', 160],
        self::ULYSSES_GALLIMARD => [self::ULYSSES, self::GALLIMARD, '9782070400102', 1088],
        self::THE_LITTLE_PRINCE_FOLIO => [self::THE_LITTLE_PRINCE, self::GALLIMARD, '9782070612758', 96],
        self::CLEAN_CODE_PEARSON => [self::CLEAN_CODE, self::PEARSON, '9782326002272', 464],
        self::GOOD_OMENS_JAI_LU => [self::GOOD_OMENS, self::JAI_LU, '9782290315101', 416],
    ];

    /**
     * Their pages are theoretical — the book's on paper, here its shortest print edition's —, what
     * they earn by; « Le Bruit des pages » has none, and earns by the minute.
     *
     * @var array<string, array{string, string, string, int, ?int, list<string>}> reference => [book, publisher, ASIN, minutes, pages, narrators in order]
     */
    private const array AUDIO_EDITIONS = [
        self::DUNE_AUDIO => [self::DUNE, self::AUDIOLIB, 'B0LISAR001', 1262, 712, ['Paul Lavoix']],
        self::GOOD_OMENS_AUDIO => [self::GOOD_OMENS, self::AUDIOLIB, 'B0LISAR002', 750, 416, ['Inès Ondes', 'Marc Timbre']],
        self::THE_SOUND_OF_PAGES_AUDIO => [self::THE_SOUND_OF_PAGES, self::AUDIOLIB, 'B0LISAR003', 300, null, ['Paul Lavoix']],
    ];

    public function __construct(
        private readonly BookDataModelFactory $bookFactory,
        private readonly AuthorPersisterGateway $authorPersisterGateway,
        private readonly NarratorPersisterGateway $narratorPersisterGateway,
        private readonly PublisherPersisterGateway $publisherPersisterGateway,
        private readonly BookPersisterGateway $bookPersisterGateway,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        /** @var array<string, AuthorDataModel> $authors */
        $authors = [];
        /** @var array<string, PublisherDataModel> $publishers */
        $publishers = [];
        /** @var array<string, NarratorDataModel> $narrators */
        $narrators = [];

        foreach (self::BOOKS as $bookReference => [$title, $authorNames]) {
            $bookAuthors = [];
            foreach ($authorNames as $name) {
                $bookAuthors[] = $authors[$name] ??= $this->authorPersisterGateway->create($this->bookFactory->buildAuthor($name));
            }
            $book = $this->bookFactory->build($title, $bookAuthors);

            foreach (self::EDITIONS as $editionReference => [$editionBook, $publisherName, $isbn, $pages]) {
                if ($editionBook !== $bookReference) {
                    continue;
                }
                $publisher = $publishers[$publisherName] ??= $this->publisherPersisterGateway->create($this->bookFactory->buildPublisher($publisherName));
                $this->addReference($editionReference, $this->bookFactory->buildPrintEdition($book, $publisher, $isbn, $pages));
            }
            foreach (self::AUDIO_EDITIONS as $editionReference => [$editionBook, $publisherName, $asin, $minutes, $pages, $narratorNames]) {
                if ($editionBook !== $bookReference) {
                    continue;
                }
                $publisher = $publishers[$publisherName] ??= $this->publisherPersisterGateway->create($this->bookFactory->buildPublisher($publisherName));
                $editionNarrators = [];
                foreach ($narratorNames as $name) {
                    $editionNarrators[] = $narrators[$name] ??= $this->narratorPersisterGateway->create($this->bookFactory->buildNarrator($name));
                }
                $this->addReference($editionReference, $this->bookFactory->buildAudioEdition($book, $publisher, $asin, null, $minutes, $pages, $editionNarrators));
            }

            $this->bookPersisterGateway->create($book);
            $this->addReference($bookReference, $book);
        }
    }
}
