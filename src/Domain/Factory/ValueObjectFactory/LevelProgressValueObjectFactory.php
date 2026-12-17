<?php

declare(strict_types=1);

namespace App\Domain\Factory\ValueObjectFactory;

use App\Domain\DTO\ValueObject\LevelProgressValueObject;

/**
 * Builds a level progress from the figures LevelProgressEvaluator worked out: the arithmetic is
 * the evaluator's, building the value is this factory's.
 */
final readonly class LevelProgressValueObjectFactory
{
    public function buildOne(int $level, int $experience, int $experienceIntoLevel, int $experienceForNextLevel): LevelProgressValueObject
    {
        return new LevelProgressValueObject($level, $experience, $experienceIntoLevel, $experienceForNextLevel);
    }
}
