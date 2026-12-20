<?php

declare(strict_types=1);

namespace App\Domain\Generator\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\Factory\DataModelFactory\Arithmetic\ArithmeticQuestionDataModelFactory;
use DateTimeImmutable;
use LogicException;
use Random\Randomizer;

use function in_array;
use function intdiv;
use function sprintf;

/**
 * The calculation put to a session, drawn at its level:
 *
 * | Level | Operations | Numbers                  | Besides                                       |
 * | ----- | ---------- | ------------------------ | --------------------------------------------- |
 * | 1     | + −        | two, from 1 to 20        |                                               |
 * | 2     | + − ×      | two, from 1 to 100       | × within the times tables                     |
 * | 3     | + − × ÷    | three, from 1 to 100     | no parentheses                                |
 * | 4     | + − × ÷    | three or four, to 1 000  | parentheses                                   |
 * | 5     | + − × ÷    | three or four, to 1 000  | parentheses, decimals with one digit after    |
 *
 * From level 3, × and ÷ always take a whole number from 2 to 10 on one side, and ÷ is exact. No
 * step goes below zero nor above 10 000; up to level 4 every step is a whole number, at level 5
 * one decimal at most.
 *
 * A calculation is a tree of operations drawn at random, its leaves numbers; one that breaks a
 * rule is drawn again. Numbers are worked in tenths, whole numbers all the way.
 */
final readonly class EquationGenerator
{
    private const string PLUS = '+';
    private const string MINUS = '−';
    private const string TIMES = '×';
    private const string DIVIDED_BY = '÷';

    /** operations, how many numbers (fewest, most), the largest number, parentheses (null: either way) */
    private const array LEVELS = [
        1 => [[self::PLUS, self::MINUS], 2, 2, 20, null],
        2 => [[self::PLUS, self::MINUS, self::TIMES], 2, 2, 100, null],
        3 => [[self::PLUS, self::MINUS, self::TIMES, self::DIVIDED_BY], 3, 3, 100, false],
        4 => [[self::PLUS, self::MINUS, self::TIMES, self::DIVIDED_BY], 3, 4, 1000, true],
        5 => [[self::PLUS, self::MINUS, self::TIMES, self::DIVIDED_BY], 3, 4, 1000, true],
    ];

    /** The level whose numbers may have a decimal. */
    private const int DECIMAL_LEVEL = 5;

    /** The level whose × keeps to the times tables: both sides small. */
    private const int TIMES_TABLES_LEVEL = 2;

    /** The small side of × and ÷. */
    private const int SMALLEST_FACTOR = 2;
    private const int LARGEST_FACTOR = 10;

    /** No step above this, in units. */
    private const int LARGEST_VALUE = 10_000;

    private const int TENTH = 10;

    private const int MAX_TRIES = 10_000;

    private const int PRECEDENCE_SUM = 1;
    private const int PRECEDENCE_PRODUCT = 2;
    private const int PRECEDENCE_NUMBER = 3;

    public function __construct(
        private Randomizer $randomizer,
        private ArithmeticQuestionDataModelFactory $questionFactory,
    ) {
    }

    public function generate(ArithmeticSessionDataModel $session, DateTimeImmutable $askedAt): ArithmeticQuestionDataModel
    {
        [$operations, $fewest, $most, $largest, $parentheses] = self::LEVELS[$session->level]
            ?? throw new LogicException(sprintf('No level %d in mental arithmetic.', $session->level));

        for ($try = 0; $try < self::MAX_TRIES; ++$try) {
            $equation = $this->draw($session->level, $operations, $this->randomizer->getInt($fewest, $most), $largest);
            if (null === $equation
                || (null !== $parentheses && $parentheses !== $equation['hasParentheses'])
                || (self::DECIMAL_LEVEL === $session->level && false === $equation['hasDecimal'])) {
                continue;
            }

            return $this->questionFactory->build($session, $equation['text'], $equation['value'], $askedAt);
        }

        throw new LogicException(sprintf('No calculation of level %d drawn in %d tries.', $session->level, self::MAX_TRIES));
    }

    /**
     * A calculation of that many numbers, or null when the draw broke a rule.
     *
     * @param list<string> $operations
     *
     * @return array{value: int, text: string, precedence: int, hasParentheses: bool, hasDecimal: bool}|null
     */
    private function draw(int $level, array $operations, int $count, int $largest): ?array
    {
        if (1 === $count) {
            return $this->number($level, $largest);
        }

        $operation = $operations[$this->randomizer->getInt(0, count($operations) - 1)];

        // × and ÷ take their small side as a number of their own: the right one.
        $isProduct = self::TIMES === $operation || self::DIVIDED_BY === $operation;
        $leftCount = true === $isProduct ? $count - 1 : $this->randomizer->getInt(1, $count - 1);

        if (self::TIMES === $operation && self::TIMES_TABLES_LEVEL === $level) {
            $left = $this->factor();
            $right = $this->factor();
        } elseif (self::DIVIDED_BY === $operation && 1 === $leftCount) {
            // A number divided: drawn as a multiple of the divisor, so the division is exact.
            $right = $this->factor();
            $quotient = $this->randomizer->getInt(1, intdiv($largest * self::TENTH, $right['value']));
            $left = $this->numberOf($quotient * $right['value']);
        } else {
            $left = $this->draw($level, $operations, $leftCount, $largest);
            $right = true === $isProduct ? $this->factor() : $this->draw($level, $operations, $count - $leftCount, $largest);
        }

        if (null === $left || null === $right) {
            return null;
        }

        // × is the same either way round: the small side is not always the right one.
        if (self::TIMES === $operation && true === $this->randomizer->getInt(0, 1) > 0) {
            [$left, $right] = [$right, $left];
        }

        return $this->combine($level, $operation, $left, $right);
    }

    /**
     * @param array{value: int, text: string, precedence: int, hasParentheses: bool, hasDecimal: bool} $left
     * @param array{value: int, text: string, precedence: int, hasParentheses: bool, hasDecimal: bool} $right
     *
     * @return array{value: int, text: string, precedence: int, hasParentheses: bool, hasDecimal: bool}|null
     */
    private function combine(int $level, string $operation, array $left, array $right): ?array
    {
        $value = match ($operation) {
            self::PLUS => $left['value'] + $right['value'],
            self::MINUS => $left['value'] - $right['value'],
            // In tenths, a product is ten times too large: one side is whole, so it divides.
            self::TIMES => 0 === ($left['value'] * $right['value']) % self::TENTH ? intdiv($left['value'] * $right['value'], self::TENTH) : null,
            default => 0 !== $right['value'] && 0 === ($left['value'] * self::TENTH) % $right['value'] ? intdiv($left['value'] * self::TENTH, $right['value']) : null,
        };

        if (null === $value
            || $value < 0
            || $value > self::LARGEST_VALUE * self::TENTH
            || (self::DECIMAL_LEVEL !== $level && 0 !== $value % self::TENTH)) {
            return null;
        }

        $precedence = true === in_array($operation, [self::PLUS, self::MINUS], true) ? self::PRECEDENCE_SUM : self::PRECEDENCE_PRODUCT;
        $leftNeedsParentheses = $left['precedence'] < $precedence;
        // On the right, an operation of the same rank needs them after − and ÷: 10 − (4 − 1).
        $rightNeedsParentheses = $right['precedence'] < $precedence
            || ($right['precedence'] === $precedence && true === in_array($operation, [self::MINUS, self::DIVIDED_BY], true));

        return [
            'value' => $value,
            'text' => sprintf(
                '%s %s %s',
                true === $leftNeedsParentheses ? '('.$left['text'].')' : $left['text'],
                $operation,
                true === $rightNeedsParentheses ? '('.$right['text'].')' : $right['text'],
            ),
            'precedence' => $precedence,
            'hasParentheses' => $leftNeedsParentheses || $rightNeedsParentheses || $left['hasParentheses'] || $right['hasParentheses'],
            'hasDecimal' => $left['hasDecimal'] || $right['hasDecimal'],
        ];
    }

    /**
     * A number from 1 to the largest; at the decimal level, one time in two with a decimal.
     *
     * @return array{value: int, text: string, precedence: int, hasParentheses: bool, hasDecimal: bool}
     */
    private function number(int $level, int $largest): array
    {
        if (self::DECIMAL_LEVEL === $level && $this->randomizer->getInt(0, 1) > 0) {
            $tenths = $this->randomizer->getInt(1, $largest * self::TENTH - 1);

            return $this->numberOf(0 === $tenths % self::TENTH ? $tenths + 1 : $tenths);
        }

        return $this->numberOf($this->randomizer->getInt(1, $largest) * self::TENTH);
    }

    /**
     * The small side of × and ÷: a whole number from 2 to 10.
     *
     * @return array{value: int, text: string, precedence: int, hasParentheses: bool, hasDecimal: bool}
     */
    private function factor(): array
    {
        return $this->numberOf($this->randomizer->getInt(self::SMALLEST_FACTOR, self::LARGEST_FACTOR) * self::TENTH);
    }

    /**
     * @return array{value: int, text: string, precedence: int, hasParentheses: bool, hasDecimal: bool}
     */
    private function numberOf(int $tenths): array
    {
        $isDecimal = 0 !== $tenths % self::TENTH;

        return [
            'value' => $tenths,
            'text' => true === $isDecimal ? sprintf('%d,%d', intdiv($tenths, self::TENTH), $tenths % self::TENTH) : (string) intdiv($tenths, self::TENTH),
            'precedence' => self::PRECEDENCE_NUMBER,
            'hasParentheses' => false,
            'hasDecimal' => $isDecimal,
        ];
    }
}
