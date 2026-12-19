<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;

/** The edition asked for is one of the book's. */
final readonly class EditionOfBookConstraint
{
    public const string EDITION_UNKNOWN = 'edition_unknown';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?EditionDataModel $edition, BookDataModel $book, array $violations = []): array
    {
        if (null === $edition || $edition->book->id !== $book->id) {
            $violations['editionId'][] = self::EDITION_UNKNOWN;
        }

        return $violations;
    }
}
