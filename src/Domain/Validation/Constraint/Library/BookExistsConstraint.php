<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;

/** The book asked for is in the catalogue. */
final readonly class BookExistsConstraint
{
    public const string BOOK_UNKNOWN = 'book_unknown';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?BookDataModel $book, array $violations = []): array
    {
        if (null === $book) {
            $violations['bookId'][] = self::BOOK_UNKNOWN;
        }

        return $violations;
    }
}
