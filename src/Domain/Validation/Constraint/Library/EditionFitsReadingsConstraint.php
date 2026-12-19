<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\Registry\Library\ReadingStatusRegistry;

/** An edition is not taken while a reading « En cours » of the book stands at a page beyond its last. */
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
            if (ReadingStatusRegistry::READING === $reading->status && ($reading->currentPage ?? 0) > $edition->pageCount) {
                $violations['editionId'][] = self::EDITION_TOO_SHORT;

                break;
            }
        }

        return $violations;
    }
}
