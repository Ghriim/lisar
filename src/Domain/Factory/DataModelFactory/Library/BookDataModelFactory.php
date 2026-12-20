<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Library;

use App\Domain\DTO\DataModel\Library\AuthorDataModel;
use App\Domain\DTO\DataModel\Library\BookAuthorDataModel;
use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\EditionNarratorDataModel;
use App\Domain\DTO\DataModel\Library\GenreDataModel;
use App\Domain\DTO\DataModel\Library\NarratorDataModel;
use App\Domain\DTO\DataModel\Library\PublisherCollectionDataModel;
use App\Domain\DTO\DataModel\Library\PublisherDataModel;
use App\Domain\DTO\DataModel\Library\SeriesDataModel;
use App\Domain\Registry\Library\EditionFormatRegistry;

/**
 * The catalogue's records: authors, narrators, publishers and their collections, genres, series,
 * books and their editions, print or audio.
 */
final readonly class BookDataModelFactory
{
    public function buildAuthor(string $name): AuthorDataModel
    {
        $author = new AuthorDataModel();
        $author->name = $name;

        return $author;
    }

    public function buildPublisher(string $name): PublisherDataModel
    {
        $publisher = new PublisherDataModel();
        $publisher->name = $name;

        return $publisher;
    }

    /** A collection of that publisher's. */
    public function buildCollection(PublisherDataModel $publisher, string $name): PublisherCollectionDataModel
    {
        $collection = new PublisherCollectionDataModel();
        $collection->publisher = $publisher;
        $collection->name = $name;

        return $collection;
    }

    public function buildGenre(string $name): GenreDataModel
    {
        $genre = new GenreDataModel();
        $genre->name = $name;

        return $genre;
    }

    public function buildSeries(string $name): SeriesDataModel
    {
        $series = new SeriesDataModel();
        $series->name = $name;

        return $series;
    }

    /**
     * @param list<AuthorDataModel> $authors         in the cover's order
     * @param list<GenreDataModel>  $secondaryGenres never the primary one
     */
    public function build(
        string $title,
        array $authors,
        ?GenreDataModel $primaryGenre = null,
        array $secondaryGenres = [],
        ?SeriesDataModel $series = null,
        ?int $seriesNumber = null,
        ?string $summary = null,
    ): BookDataModel {
        $book = new BookDataModel();
        $book->title = $title;
        $book->summary = $summary;
        $book->primaryGenre = $primaryGenre;
        foreach ($secondaryGenres as $genre) {
            $book->secondaryGenres->add($genre);
        }
        $book->series = $series;
        $book->seriesNumber = $seriesNumber;
        foreach ($authors as $position => $author) {
            $bookAuthor = new BookAuthorDataModel();
            $bookAuthor->book = $book;
            $bookAuthor->author = $author;
            $bookAuthor->position = $position;
            $book->authors->add($bookAuthor);
        }

        return $book;
    }

    public function buildNarrator(string $name): NarratorDataModel
    {
        $narrator = new NarratorDataModel();
        $narrator->name = $name;

        return $narrator;
    }

    /** A print edition of that book, measured in pages, added to its editions; in one of its publisher's collections, maybe. */
    public function buildPrintEdition(
        BookDataModel $book,
        ?PublisherDataModel $publisher,
        ?string $isbn,
        int $pageCount,
        ?string $coverUrl = null,
        ?PublisherCollectionDataModel $collection = null,
        ?int $collectionNumber = null,
    ): EditionDataModel {
        $edition = $this->buildEdition($book, EditionFormatRegistry::PRINT, $publisher, $isbn, $coverUrl);
        $edition->pageCount = $pageCount;
        $edition->collection = $collection;
        $edition->collectionNumber = $collectionNumber;

        return $edition;
    }

    /**
     * An audio edition of that book, measured in minutes and read by its narrators, added to its
     * editions. Its pages, when known, are theoretical: the book's on paper, what it earns by.
     *
     * @param list<NarratorDataModel> $narrators in the credits' order
     */
    public function buildAudioEdition(BookDataModel $book, ?PublisherDataModel $publisher, ?string $asin, ?string $isbn, int $durationMinutes, ?int $pageCount, array $narrators, ?string $coverUrl = null): EditionDataModel
    {
        $edition = $this->buildEdition($book, EditionFormatRegistry::AUDIO, $publisher, $isbn, $coverUrl);
        $edition->asin = $asin;
        $edition->durationMinutes = $durationMinutes;
        $edition->pageCount = $pageCount;
        foreach ($narrators as $position => $narrator) {
            $editionNarrator = new EditionNarratorDataModel();
            $editionNarrator->edition = $edition;
            $editionNarrator->narrator = $narrator;
            $editionNarrator->position = $position;
            $edition->narrators->add($editionNarrator);
        }

        return $edition;
    }

    private function buildEdition(BookDataModel $book, string $format, ?PublisherDataModel $publisher, ?string $isbn, ?string $coverUrl): EditionDataModel
    {
        $edition = new EditionDataModel();
        $edition->book = $book;
        $edition->format = $format;
        $edition->publisher = $publisher;
        $edition->isbn = $isbn;
        $edition->coverUrl = $coverUrl;
        $book->editions->add($edition);

        return $edition;
    }
}
