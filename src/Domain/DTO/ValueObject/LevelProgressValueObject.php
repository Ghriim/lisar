<?php

declare(strict_types=1);

namespace App\Domain\DTO\ValueObject;

/**
 * Where an amount of experience stands on the level curve: the level it gives, and how far it is
 * from the next. Worked out by LevelProgressEvaluator, built by LevelProgressValueObjectFactory.
 */
final readonly class LevelProgressValueObject
{
    public function __construct(
        public int $level,
        public int $experience,
        public int $experienceIntoLevel,
        public int $experienceForNextLevel,
    ) {
    }
}
