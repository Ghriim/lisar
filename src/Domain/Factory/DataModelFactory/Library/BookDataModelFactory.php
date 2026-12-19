<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;

final readonly class BookDataModelFactory
{
    /** A book of the common catalogue. */
    public function build(string $title, string $author, int $pageCount, ?string $coverUrl = null): BookDataModel
    {
        $book = new BookDataModel();
        $book->title = $title;
        $book->author = $author;
        $book->pageCount = $pageCount;
        $book->coverUrl = $coverUrl;

        return $book;
    }
}
