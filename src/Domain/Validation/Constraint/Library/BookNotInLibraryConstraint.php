<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;

/**
 * A book cannot be added while the person's reading of it is still « À lire » or « En cours »:
 * reading it again comes once that one has ended.
 */
final readonly class BookNotInLibraryConstraint
{
    public const string BOOK_ALREADY_IN_LIBRARY = 'book_already_in_library';

    /**
     * @param ReadingDataModel|null       $openReading the person's open reading of that book, if any
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?ReadingDataModel $openReading, array $violations = []): array
    {
        if (null !== $openReading) {
            $violations['bookId'][] = self::BOOK_ALREADY_IN_LIBRARY;
        }

        return $violations;
    }
}
