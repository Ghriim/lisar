<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Generator\Arithmetic;

use LogicException;

use function count;
use function ctype_digit;
use function mb_str_split;
use function str_replace;

/**
 * Reads a calculation as the person sees it — « (12 + 7,5) × 3 » — and works it out, by the usual
 * rules: × and ÷ before + and −, left to right, parentheses first. The test's own reading, to check
 * the generator's result against.
 */
final class ExpressionReader
{
    /** @var list<string> */
    private array $characters;

    private int $position = 0;

    public function __construct(string $expression)
    {
        $this->characters = mb_str_split(str_replace(' ', '', $expression));
    }

    public function value(): float
    {
        $value = $this->sum();
        if ($this->position !== count($this->characters)) {
            throw new LogicException('Unread characters.');
        }

        return $value;
    }

    private function sum(): float
    {
        $value = $this->product();
        while (null !== ($operation = $this->peek()) && ('+' === $operation || '−' === $operation)) {
            ++$this->position;
            $value = '+' === $operation ? $value + $this->product() : $value - $this->product();
        }

        return $value;
    }

    private function product(): float
    {
        $value = $this->factor();
        while (null !== ($operation = $this->peek()) && ('×' === $operation || '÷' === $operation)) {
            ++$this->position;
            $value = '×' === $operation ? $value * $this->factor() : $value / $this->factor();
        }

        return $value;
    }

    private function factor(): float
    {
        if ('(' === $this->peek()) {
            ++$this->position;
            $value = $this->sum();
            ++$this->position;

            return $value;
        }

        $number = '';
        while (null !== ($character = $this->peek()) && (ctype_digit($character) || ',' === $character)) {
            $number .= ',' === $character ? '.' : $character;
            ++$this->position;
        }

        return (float) $number;
    }

    private function peek(): ?string
    {
        return $this->characters[$this->position] ?? null;
    }
}
