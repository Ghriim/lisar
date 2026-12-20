<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Evaluator\Library;

use App\Domain\Evaluator\Library\BookRatingEvaluator;
use PHPUnit\Framework\TestCase;

/** A book's community rating is its readers' average, to one decimal. */
final class BookRatingEvaluatorTest extends TestCase
{
    public function testOneRatingIsTheAverage(): void
    {
        self::assertSame(9.0, (new BookRatingEvaluator())->evaluate([9]));
    }

    public function testItAveragesEveryRating(): void
    {
        self::assertSame(7.5, (new BookRatingEvaluator())->evaluate([9, 6]));
    }

    public function testItRoundsToOneDecimal(): void
    {
        // 23 / 3 = 7.666…
        self::assertSame(7.7, (new BookRatingEvaluator())->evaluate([8, 8, 7]));
        // 22 / 3 = 7.333…
        self::assertSame(7.3, (new BookRatingEvaluator())->evaluate([8, 7, 7]));
    }

    public function testNobodyRatedItIsNoRating(): void
    {
        self::assertNull((new BookRatingEvaluator())->evaluate([]));
    }
}
