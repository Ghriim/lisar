<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Library;

use App\Domain\DTO\DataModel\Library\AuthorDataModel;
use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\PublisherDataModel;
use App\Domain\DTO\Output\Library\AuthorDataOutput;
use App\Domain\DTO\Output\Library\BookDataOutput;
use App\Domain\DTO\Output\Library\EditionDataOutput;
use App\Domain\DTO\Output\Library\NarratorDataOutput;
use App\Domain\DTO\Output\Library\PublisherDataOutput;
use App\Domain\DTO\Output\PaginatedListDataOutput;

/** A book of the catalogue, its authors in order, its editions with their publishers and narrators. */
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
        foreach ($book->authors as $bookAuthor) {
            $output->authors[] = $this->buildAuthor($bookAuthor->author);
        }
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

    private function buildPublisher(PublisherDataModel $publisher): PublisherDataOutput
    {
        $output = new PublisherDataOutput();
        $output->id = (int) $publisher->id;
        $output->name = $publisher->name;

        return $output;
    }
}
