<?php

declare(strict_types=1);

namespace App\Domain\Evaluator\Library;

use function array_sum;
use function count;
use function round;

/**
 * A book's rating by its community: the ratings its readers gave it in, their average out, to one
 * decimal. Every reader weighs the same, whatever they read of it.
 */
final readonly class BookRatingEvaluator
{
    private const int DECIMALS = 1;

    /**
     * @param list<int> $ratings each from 1 to 10
     *
     * @return float|null null when nobody rated it
     */
    public function evaluate(array $ratings): ?float
    {
        if ([] === $ratings) {
            return null;
        }

        return round(array_sum($ratings) / count($ratings), self::DECIMALS);
    }
}
