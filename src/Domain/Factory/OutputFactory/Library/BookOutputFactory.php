<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Library;

use App\Domain\DTO\DataModel\Library\AuthorDataModel;
use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\GenreDataModel;
use App\Domain\DTO\DataModel\Library\PublisherDataModel;
use App\Domain\DTO\Output\Library\AuthorDataOutput;
use App\Domain\DTO\Output\Library\BookDataOutput;
use App\Domain\DTO\Output\Library\EditionDataOutput;
use App\Domain\DTO\Output\Library\GenreDataOutput;
use App\Domain\DTO\Output\Library\NarratorDataOutput;
use App\Domain\DTO\Output\Library\PublisherCollectionDataOutput;
use App\Domain\DTO\Output\Library\PublisherDataOutput;
use App\Domain\DTO\Output\Library\SeriesDataOutput;
use App\Domain\DTO\Output\PaginatedListDataOutput;

/**
 * A book of the catalogue, its authors in order, its genres and series, its editions with their
 * publishers, collections and narrators.
 */
final readonly class BookOutputFactory
{
    /**
     * @param BookDataModel[] $books
     *
     * @return list<BookDataOutput>
     */
    public function buildMany(array $books): array
    {
        $outputs = [];
        foreach ($books as $book) {
            $outputs[] = $this->buildOne($book);
        }

        return $outputs;
    }

    public function buildOne(BookDataModel $book): BookDataOutput
    {
        $output = new BookDataOutput();
        $output->id = (int) $book->id;
        $output->title = $book->title;
        $output->summary = $book->summary;
        foreach ($book->authors as $bookAuthor) {
            $output->authors[] = $this->buildAuthor($bookAuthor->author);
        }
        $output->primaryGenre = null === $book->primaryGenre ? null : $this->buildGenre($book->primaryGenre);
        foreach ($book->secondaryGenres as $genre) {
            $output->secondaryGenres[] = $this->buildGenre($genre);
        }
        if (null !== $book->series) {
            $output->series = new SeriesDataOutput();
            $output->series->id = (int) $book->series->id;
            $output->series->name = $book->series->name;
        }
        $output->seriesNumber = $book->seriesNumber;
        $output->ratingAverage = $book->ratingAverage;
        $output->ratingCount = $book->ratingCount;
        foreach ($book->editions as $edition) {
            $output->editions[] = $this->buildEdition($edition);
        }

        return $output;
    }

    public function buildEdition(EditionDataModel $edition): EditionDataOutput
    {
        $output = new EditionDataOutput();
        $output->id = (int) $edition->id;
        $output->format = $edition->format;
        $output->publisher = null === $edition->publisher ? null : $this->buildPublisher($edition->publisher);
        if (null !== $edition->collection) {
            $output->collection = new PublisherCollectionDataOutput();
            $output->collection->id = (int) $edition->collection->id;
            $output->collection->name = $edition->collection->name;
        }
        $output->collectionNumber = $edition->collectionNumber;
        $output->isbn = $edition->isbn;
        $output->asin = $edition->asin;
        $output->pageCount = $edition->pageCount;
        $output->durationMinutes = $edition->durationMinutes;
        foreach ($edition->narrators as $editionNarrator) {
            $narrator = new NarratorDataOutput();
            $narrator->id = (int) $editionNarrator->narrator->id;
            $narrator->name = $editionNarrator->narrator->name;
            $output->narrators[] = $narrator;
        }
        $output->coverUrl = $edition->coverUrl;

        return $output;
    }

    /**
     * @param BookDataModel[] $books
     *
     * @return PaginatedListDataOutput<BookDataOutput>
     */
    public function buildPaginated(array $books, int $total, int $page, int $perPage): PaginatedListDataOutput
    {
        /** @var PaginatedListDataOutput<BookDataOutput> $output */
        $output = new PaginatedListDataOutput();
        $output->items = $this->buildMany($books);
        $output->total = $total;
        $output->page = $page;
        $output->perPage = $perPage;

        return $output;
    }

    private function buildAuthor(AuthorDataModel $author): AuthorDataOutput
    {
        $output = new AuthorDataOutput();
        $output->id = (int) $author->id;
        $output->name = $author->name;

        return $output;
    }

    private function buildGenre(GenreDataModel $genre): GenreDataOutput
    {
        $output = new GenreDataOutput();
        $output->id = (int) $genre->id;
        $output->name = $genre->name;

        return $output;
    }

    private function buildPublisher(PublisherDataModel $publisher): PublisherDataOutput
    {
        $output = new PublisherDataOutput();
        $output->id = (int) $publisher->id;
        $output->name = $publisher->name;

        return $output;
    }
}
