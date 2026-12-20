<?php

declare(strict_types=1);

namespace App\Fixtures\Library;

use App\Domain\DTO\DataModel\Library\AuthorDataModel;
use App\Domain\DTO\DataModel\Library\GenreDataModel;
use App\Domain\DTO\DataModel\Library\NarratorDataModel;
use App\Domain\DTO\DataModel\Library\PublisherCollectionDataModel;
use App\Domain\DTO\DataModel\Library\PublisherDataModel;
use App\Domain\Factory\DataModelFactory\Library\BookDataModelFactory;
use App\Domain\Gateway\Persister\Library\AuthorPersisterGateway;
use App\Domain\Gateway\Persister\Library\BookPersisterGateway;
use App\Domain\Gateway\Persister\Library\GenrePersisterGateway;
use App\Domain\Gateway\Persister\Library\NarratorPersisterGateway;
use App\Domain\Gateway\Persister\Library\PublisherCollectionPersisterGateway;
use App\Domain\Gateway\Persister\Library\PublisherPersisterGateway;
use App\Domain\Gateway\Persister\Library\SeriesPersisterGateway;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * The common book catalogue, until the third-party book API fills it: a handful of books, one of
 * them by two authors, two of them in two print editions, two heard in audio — one read by two
 * narrators —, one heard only, with no print edition; no cover — the website draws a placeholder.
 * Every book has a summary but « Le Bruit des pages », written here in place of the book APIs'.
 * The ISBNs and ASINs are made up, the ISBNs' check digit right, and so are the narrators.
 *
 * Every book has a primary genre but « Le Bruit des pages », most have secondary ones; Dune opens
 * a series; two editions are in Gallimard's collections, one numbered, one not.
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

    private const string FOLIO = 'Folio';
    private const string FOLIO_JUNIOR = 'Folio Junior';

    /**
     * @var array<string, array{?string, list<string>, ?string, ?int}> book => [primary genre, secondary genres, series, volume]
     */
    private const array CLASSIFICATION = [
        self::DUNE => ['Science-fiction', ['Aventure'], 'Le Cycle de Dune', 1],
        self::SAPIENS => ['Histoire', ['Essai'], null, null],
        self::THE_STRANGER => ['Roman', ['Philosophie'], null, null],
        self::ULYSSES => ['Roman', [], null, null],
        self::THE_LITTLE_PRINCE => ['Conte', ['Jeunesse', 'Philosophie'], null, null],
        self::CLEAN_CODE => ['Informatique', [], null, null],
        self::GOOD_OMENS => ['Fantasy', ['Humour'], null, null],
        self::THE_SOUND_OF_PAGES => [null, [], null, null],
    ];

    /** @var array<string, string> book => its summary; « Le Bruit des pages » has none */
    private const array SUMMARIES = [
        self::DUNE => 'Sur Arrakis, planète désertique et seule source de l\'épice, la famille Atréides reçoit un fief empoisonné. Trahi, le jeune Paul trouve refuge parmi les Fremen du désert, et découvre ce que l\'avenir attend de lui.',
        self::SAPIENS => 'Comment une espèce de primates insignifiante est devenue la maîtresse de la planète : la révolution cognitive, la révolution agricole, l\'unification de l\'humanité et la révolution scientifique, racontées d\'une traite.',
        self::THE_STRANGER => 'Meursault apprend la mort de sa mère sans verser une larme, puis, sur une plage d\'Alger écrasée de soleil, tue un homme. Son procès juge moins son crime que son indifférence.',
        self::ULYSSES => 'Une journée à Dublin, le 16 juin 1904, dans les pas de Leopold Bloom et de Stephen Dedalus, chaque épisode écrit dans un style qui lui est propre.',
        self::THE_LITTLE_PRINCE => 'Un aviateur en panne dans le Sahara rencontre un petit garçon venu d\'une autre planète, qui lui raconte son voyage d\'astéroïde en astéroïde et sa rose restée là-haut.',
        self::CLEAN_CODE => 'Ce qui distingue un code propre d\'un code qui fonctionne à peine : nommer, découper, commenter, tester et remanier, exemples à l\'appui.',
        self::GOOD_OMENS => 'L\'Apocalypse est prévue pour samedi. Un ange et un démon, installés sur Terre depuis la nuit des temps et plutôt attachés à ses agréments, décident de l\'empêcher, à condition de retrouver l\'Antéchrist égaré.',
    ];

    /** @var array<string, array{string, ?int}> edition => [its publisher's collection, number] */
    private const array COLLECTIONS = [
        self::THE_STRANGER_FOLIO => [self::FOLIO, 2],
        self::THE_LITTLE_PRINCE_FOLIO => [self::FOLIO_JUNIOR, null],
    ];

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
        private readonly GenrePersisterGateway $genrePersisterGateway,
        private readonly SeriesPersisterGateway $seriesPersisterGateway,
        private readonly PublisherCollectionPersisterGateway $collectionPersisterGateway,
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
        /** @var array<string, GenreDataModel> $genres */
        $genres = [];
        /** @var array<string, PublisherCollectionDataModel> $collections */
        $collections = [];

        foreach (self::BOOKS as $bookReference => [$title, $authorNames]) {
            $bookAuthors = [];
            foreach ($authorNames as $name) {
                $bookAuthors[] = $authors[$name] ??= $this->authorPersisterGateway->create($this->bookFactory->buildAuthor($name));
            }
            [$primaryGenreName, $secondaryGenreNames, $seriesName, $seriesNumber] = self::CLASSIFICATION[$bookReference];
            $primaryGenre = null === $primaryGenreName ? null : $genres[$primaryGenreName] ??= $this->genrePersisterGateway->create($this->bookFactory->buildGenre($primaryGenreName));
            $secondaryGenres = [];
            foreach ($secondaryGenreNames as $name) {
                $secondaryGenres[] = $genres[$name] ??= $this->genrePersisterGateway->create($this->bookFactory->buildGenre($name));
            }
            // Each series has one book here: nothing to share between books yet.
            $series = null === $seriesName ? null : $this->seriesPersisterGateway->create($this->bookFactory->buildSeries($seriesName));
            $book = $this->bookFactory->build($title, $bookAuthors, $primaryGenre, $secondaryGenres, $series, $seriesNumber, self::SUMMARIES[$bookReference] ?? null);

            foreach (self::EDITIONS as $editionReference => [$editionBook, $publisherName, $isbn, $pages]) {
                if ($editionBook !== $bookReference) {
                    continue;
                }
                $publisher = $publishers[$publisherName] ??= $this->publisherPersisterGateway->create($this->bookFactory->buildPublisher($publisherName));
                $collection = null;
                $collectionNumber = null;
                if (isset(self::COLLECTIONS[$editionReference])) {
                    [$collectionName, $collectionNumber] = self::COLLECTIONS[$editionReference];
                    $collection = $collections[$collectionName] ??= $this->collectionPersisterGateway->create($this->bookFactory->buildCollection($publisher, $collectionName));
                }
                $this->addReference($editionReference, $this->bookFactory->buildPrintEdition($book, $publisher, $isbn, $pages, null, $collection, $collectionNumber));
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
