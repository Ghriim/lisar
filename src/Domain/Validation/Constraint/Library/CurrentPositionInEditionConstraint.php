<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\Registry\Library\EditionFormatRegistry;

/** A current position goes no further than the end of the reading's edition: its last page, or its last minute in audio. */
final readonly class CurrentPositionInEditionConstraint
{
    public const string CURRENT_POSITION_BEYOND_EDITION = 'current_position_beyond_edition';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?int $position, EditionDataModel $edition, array $violations = []): array
    {
        if (null !== $position && $position > ((EditionFormatRegistry::AUDIO === $edition->format ? $edition->durationMinutes : $edition->pageCount) ?? 0)) {
            $violations['currentPosition'][] = self::CURRENT_POSITION_BEYOND_EDITION;
        }

        return $violations;
    }
}
