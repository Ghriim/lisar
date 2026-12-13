<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Training;

/**
 * A finished workout is corrected the day it was finished only: from the next day on, it is
 * frozen. Whether it is comes from WorkoutFreeze, read by the use case.
 */
final readonly class WorkoutNotFrozenConstraint
{
    public const string FROZEN = 'workout_frozen';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(bool $isFrozen, array $violations = []): array
    {
        if (true === $isFrozen) {
            $violations['workout'][] = self::FROZEN;
        }

        return $violations;
    }
}
