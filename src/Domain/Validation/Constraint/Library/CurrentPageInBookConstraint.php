<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;

/** A current page goes no further than the book's last page. */
final readonly class CurrentPageInBookConstraint
{
    public const string CURRENT_PAGE_BEYOND_BOOK = 'current_page_beyond_book';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?int $page, BookDataModel $book, array $violations = []): array
    {
        if (null !== $page && $page > $book->pageCount) {
            $violations['currentPage'][] = self::CURRENT_PAGE_BEYOND_BOOK;
        }

        return $violations;
    }
}
