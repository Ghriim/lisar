<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;

/** The last reading of a book is not deleted alone: the book is taken out of the library with it. */
final readonly class NotLastReadingConstraint
{
    public const string LAST_READING = 'last_reading';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(ReadingDataModel $reading, array $violations = []): array
    {
        if ($reading->userBook->readings->count() <= 1) {
            $violations['id'][] = self::LAST_READING;
        }

        return $violations;
    }
}
