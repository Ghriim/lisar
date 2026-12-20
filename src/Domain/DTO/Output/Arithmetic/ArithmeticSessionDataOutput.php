<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Arithmetic;

/**
 * A session of mental arithmetic as it stands. Answering a calculation answers it with the
 * correction of that calculation and the next one; the history leaves both out.
 */
final class ArithmeticSessionDataOutput
{
    public int $id;

    public int $level;

    public string $startedAt;

    /** 60 seconds after its start: an answer past it is refused. */
    public string $endsAt;

    public int $rightAnswerCount;

    public int $answerCount;

    /** What it earned, as it stands. */
    public int $experience = 0;

    /** The calculation just answered, corrected; null when none was. */
    public ?ArithmeticQuestionDataOutput $correction = null;

    /** The calculation to solve now; null in the history. */
    public ?ArithmeticQuestionDataOutput $question = null;
}
