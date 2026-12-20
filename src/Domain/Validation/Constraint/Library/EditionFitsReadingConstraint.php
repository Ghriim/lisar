<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\Registry\Library\EditionFormatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;

/**
 * A reading « En cours » does not move to an edition of the same format that ends before where it
 * stands. Across formats the position does not carry over: it is set back to unsaid.
 */
final readonly class EditionFitsReadingConstraint
{
    public const string EDITION_TOO_SHORT = 'edition_too_short';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(EditionDataModel $edition, ReadingDataModel $reading, array $violations = []): array
    {
        if (ReadingStatusRegistry::READING === $reading->status
            && $reading->edition->format === $edition->format
            && ($reading->currentPosition ?? 0) > ((EditionFormatRegistry::AUDIO === $edition->format ? $edition->durationMinutes : $edition->pageCount) ?? 0)) {
            $violations['editionId'][] = self::EDITION_TOO_SHORT;
        }

        return $violations;
    }
}
