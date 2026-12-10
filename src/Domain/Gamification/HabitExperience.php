<?php

declare(strict_types=1);

namespace App\Domain\Gamification;

use App\Domain\DTO\DataModel\Habits\HabitSubscriptionDataModel;
use App\Domain\Registry\Gamification\StatRegistry;

/**
 * What a kept habit day earns, and where: 20, planned or not, to the habit's category's stat —
 * Volonté in none. A long run earns more: +10 % once it has lasted 7 days, +15 % at 4 weeks, +20 %
 * at 12 weeks, counted in calendar days; the day reaching a step already earns it.
 */
final readonly class HabitExperience
{
    private const int BASE = 20;

    /** run length in days => bonus percent, longest first */
    private const array BONUS_BY_RUN = [
        84 => 20,
        28 => 15,
        7 => 10,
    ];

    /** @param int $runLength the calendar days the run in progress has lasted on the day kept */
    public function amountFor(int $runLength): int
    {
        return intdiv(self::BASE * (100 + $this->bonusPercentFor($runLength)), 100);
    }

    public function bonusPercentFor(int $runLength): int
    {
        foreach (self::BONUS_BY_RUN as $days => $percent) {
            if ($runLength >= $days) {
                return $percent;
            }
        }

        return 0;
    }

    public function statFor(HabitSubscriptionDataModel $subscription): string
    {
        return $subscription->habit->category->stat ?? StatRegistry::UNFILED;
    }
}
