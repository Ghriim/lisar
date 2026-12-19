<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\Output\Library\BookDataOutput;
use App\Domain\DTO\Output\PaginatedListDataOutput;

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
        $output->author = $book->author;
        $output->pageCount = $book->pageCount;
        $output->coverUrl = $book->coverUrl;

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
}
