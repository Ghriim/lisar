<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;

/** A book is in a person's library once: one already there is read again from its own window. */
final readonly class BookNotInLibraryConstraint
{
    public const string BOOK_ALREADY_IN_LIBRARY = 'book_already_in_library';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?UserBookDataModel $userBook, array $violations = []): array
    {
        if (null !== $userBook) {
            $violations['bookId'][] = self::BOOK_ALREADY_IN_LIBRARY;
        }

        return $violations;
    }
}
