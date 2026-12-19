<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\Registry\Library\EditionFormatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;

/**
 * An edition is not taken while a reading « En cours » of the book, in an edition of the same format,
 * stands beyond its end. Across formats the position does not carry over: it is set back to unsaid.
 */
final readonly class EditionFitsReadingsConstraint
{
    public const string EDITION_TOO_SHORT = 'edition_too_short';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(EditionDataModel $edition, UserBookDataModel $userBook, array $violations = []): array
    {
        foreach ($userBook->readings as $reading) {
            if (ReadingStatusRegistry::READING === $reading->status
                && $reading->edition->format === $edition->format
                && ($reading->currentPosition ?? 0) > ((EditionFormatRegistry::AUDIO === $edition->format ? $edition->durationMinutes : $edition->pageCount) ?? 0)) {
                $violations['editionId'][] = self::EDITION_TOO_SHORT;

                break;
            }
        }

        return $violations;
    }
}
