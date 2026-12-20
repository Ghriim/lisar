<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Arithmetic;

/** The screen of mental arithmetic: the levels, and what today has earned against the ceiling. */
final class ArithmeticOverviewDataOutput
{
    /** @var list<ArithmeticLevelDataOutput> the five, in order */
    public array $levels = [];

    /** Right answers in one session at a level that open the next. */
    public int $unlockThreshold;

    public int $sessionSeconds;

    public int $experienceToday;

    public int $experienceCeiling;
}
