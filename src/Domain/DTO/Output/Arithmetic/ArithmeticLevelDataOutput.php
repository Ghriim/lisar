<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Arithmetic;

/** A level of mental arithmetic, for the caller. */
final class ArithmeticLevelDataOutput
{
    public int $level;

    public bool $isUnlocked;

    /** The most right answers in one session at this level; null when never played. */
    public ?int $record = null;

    public int $experiencePerRightAnswer;
}
