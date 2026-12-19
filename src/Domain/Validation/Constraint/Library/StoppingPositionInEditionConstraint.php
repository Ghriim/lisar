<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\Registry\Library\EditionFormatRegistry;

/** A reading stops before the end of its edition — its last page, or its last minute in audio: stopping there is having read it. */
final readonly class StoppingPositionInEditionConstraint
{
    public const string STOPPED_AT_POSITION_BEYOND_EDITION = 'stopped_at_position_beyond_edition';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?int $position, EditionDataModel $edition, array $violations = []): array
    {
        if (null !== $position && $position >= ((EditionFormatRegistry::AUDIO === $edition->format ? $edition->durationMinutes : $edition->pageCount) ?? 0)) {
            $violations['stoppedAtPosition'][] = self::STOPPED_AT_POSITION_BEYOND_EDITION;
        }

        return $violations;
    }
}
