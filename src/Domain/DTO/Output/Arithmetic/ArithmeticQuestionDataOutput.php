<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Arithmetic;

/** A calculation: to solve — its result kept back —, or answered — with its result and the answer given. */
final class ArithmeticQuestionDataOutput
{
    public int $id;

    /** As shown: « (12 + 7) × 3 », « 12,5 + 3 ». */
    public string $expression;

    /** Null while unanswered. */
    public ?float $answer = null;

    public ?float $givenAnswer = null;

    public ?bool $isRight = null;
}
