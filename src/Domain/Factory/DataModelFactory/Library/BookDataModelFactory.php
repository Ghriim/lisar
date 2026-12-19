<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Library;

use App\Domain\DTO\DataModel\Library\AuthorDataModel;
use App\Domain\DTO\DataModel\Library\BookAuthorDataModel;
use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\PublisherDataModel;

/** The catalogue's records: authors, publishers, books and their editions. */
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

    /** @param list<AuthorDataModel> $authors in the cover's order */
    public function build(string $title, array $authors): BookDataModel
    {
        $book = new BookDataModel();
        $book->title = $title;
        foreach ($authors as $position => $author) {
            $bookAuthor = new BookAuthorDataModel();
            $bookAuthor->book = $book;
            $bookAuthor->author = $author;
            $bookAuthor->position = $position;
            $book->authors->add($bookAuthor);
        }

        return $book;
    }

    /** An edition of that book, added to its editions. */
    public function buildEdition(BookDataModel $book, ?PublisherDataModel $publisher, ?string $isbn, int $pageCount, ?string $coverUrl = null): EditionDataModel
    {
        $edition = new EditionDataModel();
        $edition->book = $book;
        $edition->publisher = $publisher;
        $edition->isbn = $isbn;
        $edition->pageCount = $pageCount;
        $edition->coverUrl = $coverUrl;
        $book->editions->add($edition);

        return $edition;
    }
}
