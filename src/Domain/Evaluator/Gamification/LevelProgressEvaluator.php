<?php

declare(strict_types=1);

namespace App\Domain\Evaluator\Gamification;

use App\Domain\DTO\ValueObject\LevelProgressValueObject;
use App\Domain\Factory\ValueObjectFactory\LevelProgressValueObjectFactory;

use function intdiv;
use function max;

/**
 * Where an amount of experience stands on the level curve — the same curve for every stat and for
 * the global level. Everyone starts at level 1 with 0 XP; going from level N to level N + 1 takes
 * 50 × N²: 50 for level 2, 200 more for level 3, 14 250 in all for level 10.
 */
final readonly class LevelProgressEvaluator
{
    private const int STEP = 50;

    public function __construct(private LevelProgressValueObjectFactory $levelProgressValueObjectFactory)
    {
    }

    public function evaluate(int $experience): LevelProgressValueObject
    {
        $level = 1;
        while ($this->experienceToReach($level + 1) <= $experience) {
            ++$level;
        }

        return $this->levelProgressValueObjectFactory->buildOne(
            $level,
            $experience,
            $experience - $this->experienceToReach($level),
            self::STEP * $level * $level,
        );
    }

    /** All the experience a level takes, from 0: 0 for level 1, 50 for level 2, 250 for level 3. */
    private function experienceToReach(int $level): int
    {
        $below = max(0, $level - 1);

        // 50 × (1² + 2² + … + (L - 1)²)
        return intdiv(self::STEP * $below * ($below + 1) * (2 * $below + 1), 6);
    }
}
