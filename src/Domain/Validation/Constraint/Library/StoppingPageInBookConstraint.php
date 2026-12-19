<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;

/** A reading stops before the book's last page: stopping on it is having read it. */
final readonly class StoppingPageInBookConstraint
{
    public const string STOPPED_AT_PAGE_BEYOND_BOOK = 'stopped_at_page_beyond_book';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?int $page, BookDataModel $book, array $violations = []): array
    {
        if (null !== $page && $page >= $book->pageCount) {
            $violations['stoppedAtPage'][] = self::STOPPED_AT_PAGE_BEYOND_BOOK;
        }

        return $violations;
    }
}
