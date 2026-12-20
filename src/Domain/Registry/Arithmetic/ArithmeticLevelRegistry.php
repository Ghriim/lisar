<?php

declare(strict_types=1);

namespace App\Domain\Registry\Arithmetic;

/**
 * The levels of mental arithmetic, from 1 to 5, and what a session is: 60 seconds. Level 1 is
 * open from the start; a level opens the next with UNLOCK_THRESHOLD right answers in one session.
 * What each level asks is EquationGenerator's; what it earns, ArithmeticXpEvaluator's.
 */
interface ArithmeticLevelRegistry
{
    public const int FIRST = 1;
    public const int LAST = 5;

    public const array ALL = [1, 2, 3, 4, 5];

    /** Right answers in one session at a level that open the next one. */
    public const int UNLOCK_THRESHOLD = 15;

    /** A session's length, counted from the start the server noted. */
    public const int SESSION_SECONDS = 60;
}
