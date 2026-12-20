<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Arithmetic;

use App\Domain\DTO\Output\Arithmetic\ArithmeticLevelDataOutput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticOverviewDataOutput;
use App\Domain\Evaluator\Gamification\ArithmeticXpEvaluator;
use App\Domain\Registry\Arithmetic\ArithmeticLevelRegistry;
use App\Domain\Validation\Constraint\Arithmetic\ArithmeticLevelUnlockedConstraint;

final readonly class ArithmeticOverviewOutputFactory
{
    /**
     * @param array<int, int> $records level => the most right answers in one session there
     */
    public function buildOne(array $records, int $experienceToday): ArithmeticOverviewDataOutput
    {
        $output = new ArithmeticOverviewDataOutput();
        foreach (ArithmeticLevelRegistry::ALL as $level) {
            $levelOutput = new ArithmeticLevelDataOutput();
            $levelOutput->level = $level;
            // Open by the same rule that lets a session start there.
            $levelOutput->isUnlocked = [] === ArithmeticLevelUnlockedConstraint::validate($level, $records);
            $levelOutput->record = $records[$level] ?? null;
            $levelOutput->experiencePerRightAnswer = ArithmeticXpEvaluator::AMOUNT_BY_LEVEL[$level];
            $output->levels[] = $levelOutput;
        }
        $output->unlockThreshold = ArithmeticLevelRegistry::UNLOCK_THRESHOLD;
        $output->sessionSeconds = ArithmeticLevelRegistry::SESSION_SECONDS;
        $output->experienceToday = $experienceToday;
        $output->experienceCeiling = ArithmeticXpEvaluator::DAILY_CEILING;

        return $output;
    }
}
