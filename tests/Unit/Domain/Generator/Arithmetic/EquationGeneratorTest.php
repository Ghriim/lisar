<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Generator\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\Factory\DataModelFactory\Arithmetic\ArithmeticQuestionDataModelFactory;
use App\Domain\Generator\Arithmetic\EquationGenerator;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

use function array_filter;
use function array_unique;
use function count;
use function in_array;
use function preg_match_all;
use function str_contains;

/**
 * Many draws at each level, each checked against the level's rules: how many numbers and how
 * large, the operations, the parentheses, the decimals — and that the result is the calculation's,
 * worked out here again by a reading of the text alone.
 */
final class EquationGeneratorTest extends TestCase
{
    private const int DRAWS = 400;

    private const array NUMBER_PATTERN = ['/\d+(?:,\d)?/u'];

    public function testLevelOneAddsAndSubtractsTwoNumbersUpToTwenty(): void
    {
        $this->assertEveryDraw(1, operations: ['+', '−'], numberCounts: [2], largest: 20, parentheses: null, decimals: false);
    }

    public function testLevelTwoMultipliesWithinTheTimesTables(): void
    {
        foreach ($this->draws(2) as $question) {
            if (str_contains($question->expression, '×')) {
                self::assertSame([], array_filter($this->numbersOf($question->expression), static fn (float $number): bool => $number > 10), $question->expression);
            }
        }
        $this->assertEveryDraw(2, operations: ['+', '−', '×'], numberCounts: [2], largest: 100, parentheses: null, decimals: false);
    }

    public function testLevelThreeUsesTheFourOperationsOnThreeNumbersWithoutParentheses(): void
    {
        $this->assertEveryDraw(3, operations: ['+', '−', '×', '÷'], numberCounts: [3], largest: 100, parentheses: false, decimals: false);
    }

    public function testLevelFourHasParentheses(): void
    {
        $this->assertEveryDraw(4, operations: ['+', '−', '×', '÷'], numberCounts: [3, 4], largest: 1000, parentheses: true, decimals: false);
    }

    public function testLevelFiveHasDecimals(): void
    {
        $this->assertEveryDraw(5, operations: ['+', '−', '×', '÷'], numberCounts: [3, 4], largest: 1000, parentheses: true, decimals: true);
    }

    /** Every operation turns up, not only the easy ones. */
    public function testEachOperationIsDrawn(): void
    {
        $operations = [];
        foreach ($this->draws(3) as $question) {
            foreach (['+', '−', '×', '÷'] as $operation) {
                if (str_contains($question->expression, $operation)) {
                    $operations[] = $operation;
                }
            }
        }

        self::assertCount(4, array_unique($operations));
    }

    /** Seeded the same, the same calculations. */
    public function testASeedDrawsTheSameCalculations(): void
    {
        self::assertSame(
            array_map(static fn (ArithmeticQuestionDataModel $question): string => $question->expression, $this->draws(4, 20)),
            array_map(static fn (ArithmeticQuestionDataModel $question): string => $question->expression, $this->draws(4, 20)),
        );
    }

    public function testItLinksTheCalculationToItsSession(): void
    {
        $session = $this->session(1);
        $askedAt = new DateTimeImmutable('2026-12-20T10:00:00Z');

        $question = $this->generator()->generate($session, $askedAt);

        self::assertSame($session, $question->session);
        self::assertSame($askedAt, $question->askedAt);
        self::assertNull($question->answeredAt);
    }

    public function testItRefusesALevelThatDoesNotExist(): void
    {
        $this->expectException(LogicException::class);

        $this->generator()->generate($this->session(6), new DateTimeImmutable());
    }

    /**
     * @param list<string> $operations
     * @param list<int>    $numberCounts
     */
    private function assertEveryDraw(int $level, array $operations, array $numberCounts, int $largest, ?bool $parentheses, bool $decimals): void
    {
        foreach ($this->draws($level) as $question) {
            $expression = $question->expression;
            $numbers = $this->numbersOf($expression);

            self::assertContains(count($numbers), $numberCounts, $expression);
            foreach ($numbers as $number) {
                self::assertGreaterThan(0, $number, $expression);
                self::assertLessThanOrEqual($largest, $number, $expression);
            }
            foreach (['+', '−', '×', '÷'] as $operation) {
                if (false === in_array($operation, $operations, true)) {
                    self::assertStringNotContainsString($operation, $expression);
                }
            }
            if (null !== $parentheses) {
                self::assertSame($parentheses, str_contains($expression, '('), $expression);
            }
            self::assertSame($decimals, str_contains($expression, ','), $expression);

            // Worked out again from the text: the result is the calculation's.
            self::assertSame($question->answerInTenths, (int) round((new ExpressionReader($expression))->value() * 10), $expression);
            self::assertGreaterThanOrEqual(0, $question->answerInTenths, $expression);
            self::assertLessThanOrEqual(100_000, $question->answerInTenths, $expression);
            if (false === $decimals) {
                self::assertSame(0, $question->answerInTenths % 10, $expression);
            }
        }
    }

    /** @return list<float> */
    private function numbersOf(string $expression): array
    {
        preg_match_all(self::NUMBER_PATTERN[0], $expression, $matches);

        return array_map(static fn (string $number): float => (float) str_replace(',', '.', $number), $matches[0]);
    }

    /** @return list<ArithmeticQuestionDataModel> */
    private function draws(int $level, int $count = self::DRAWS): array
    {
        $generator = $this->generator();
        $session = $this->session($level);
        $draws = [];
        for ($index = 0; $index < $count; ++$index) {
            $draws[] = $generator->generate($session, new DateTimeImmutable('2026-12-20T10:00:00Z'));
        }

        return $draws;
    }

    private function generator(): EquationGenerator
    {
        return new EquationGenerator(new Randomizer(new Mt19937(42)), new ArithmeticQuestionDataModelFactory());
    }

    private function session(int $level): ArithmeticSessionDataModel
    {
        $session = new ArithmeticSessionDataModel();
        $session->level = $level;

        return $session;
    }
}
