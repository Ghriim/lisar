<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Arithmetic;

use App\Domain\Registry\Arithmetic\ArithmeticLevelRegistry;

/**
 * A level is open: the first always, any other once the level before it had UNLOCK_THRESHOLD
 * right answers in one session. Records never go down, so a level once open stays open. The screen
 * of mental arithmetic asks it too, to show which levels are.
 */
final readonly class ArithmeticLevelUnlockedConstraint
{
    public const string LEVEL_LOCKED = 'level_locked';

    /**
     * @param array<int, int>             $records    level => the most right answers in one session there
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(int $level, array $records, array $violations = []): array
    {
        if (ArithmeticLevelRegistry::FIRST !== $level && ($records[$level - 1] ?? 0) < ArithmeticLevelRegistry::UNLOCK_THRESHOLD) {
            $violations['level'][] = self::LEVEL_LOCKED;
        }

        return $violations;
    }
}
