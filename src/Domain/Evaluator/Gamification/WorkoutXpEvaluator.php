<?php

declare(strict_types=1);

namespace App\Domain\Evaluator\Gamification;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutSetDataModel;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Registry\Gamification\StatRegistry;

/**
 * What a finished workout earns, and where: what each of its movements earns, to that movement's
 * stats, and 50 to Volonté for having gone to train.
 *
 * A done set earns its movement's experience base multiplied by every measure the movement
 * tracks — reps as typed, the weight in kg, the distance in km, the duration in minutes. Distance
 * and duration together count as distance × speed, in km and km/h, so that the pace earns. A
 * measure at zero — only the weight can be — leaves the product rather than cancelling it. The
 * set's type changes nothing.
 *
 * A movement's sets are added up, rounded down to a whole number, then shared out between its
 * stats: the primary alone takes it all; with secondaries, the primary takes 70 % and the other
 * 30 % is split evenly between them, a secondary's share rounded down and what rounding leaves
 * going to the primary, so that nothing is lost nor made up; the same movement twice in a workout is two entries, each rounded on its own. The gains
 * come one per stat, earned when the workout was finished. A workout not finished yet is answered
 * as finished now.
 *
 * @implements XpEvaluatorInterface<WorkoutDataModel>
 */
final readonly class WorkoutXpEvaluator implements XpEvaluatorInterface
{
    private const int FINISHING_BONUS = 50;

    private const int PRIMARY_PERCENT = 70;

    private const string FINISHING_BONUS_STAT = StatRegistry::WILLPOWER;

    // A product of floats lands a hair under the whole number it means: 0.05 × 10 × 80 is not
    // always 40.0. Rounded to this many decimals before it is rounded down.
    private const int PRECISION = 6;

    public function __construct(
        private ExperienceGainDataModelFactory $experienceGainDataModelFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    public function evaluate(DataModelInterface $source): array
    {
        /** @var array<string, int> $byStat */
        $byStat = [];
        foreach ($source->blocks as $block) {
            foreach ($block->exercises as $exercise) {
                $earned = 0.0;
                foreach ($exercise->sets as $set) {
                    if (true === $set->isComplete) {
                        $earned += $this->earnedBy($exercise->movement, $set);
                    }
                }

                $shares = $this->split($exercise->movement, (int) floor(round($earned, self::PRECISION)));
                foreach ($shares as $stat => $share) {
                    $byStat[$stat] = ($byStat[$stat] ?? 0) + $share;
                }
            }
        }
        $byStat[self::FINISHING_BONUS_STAT] = ($byStat[self::FINISHING_BONUS_STAT] ?? 0) + self::FINISHING_BONUS;

        $earnedAt = $source->finishedAt ?? $this->clock->now();
        $gains = [];
        foreach ($byStat as $stat => $amount) {
            if ($amount > 0) {
                $gains[] = $this->experienceGainDataModelFactory->buildForWorkout($source, $stat, $amount, $earnedAt);
            }
        }

        return $gains;
    }

    private function earnedBy(MovementDataModel $movement, WorkoutSetDataModel $set): float
    {
        $factors = [];

        if (true === $movement->tracksReps && null !== $set->reps) {
            $factors[] = (float) $set->reps;
        }
        if (true === $movement->tracksWeight && null !== $set->weightInKilograms) {
            $factors[] = $set->weightInKilograms;
        }

        $kilometres = true === $movement->tracksDistance && null !== $set->distanceInMetres ? $set->distanceInMetres / 1000 : null;
        $hours = true === $movement->tracksDuration && null !== $set->durationInSeconds ? $set->durationInSeconds / 3600 : null;
        if (null !== $kilometres) {
            $factors[] = $kilometres;
        }
        if (null !== $kilometres && null !== $hours && $hours > 0) {
            $factors[] = $kilometres / $hours;
        } elseif (null !== $hours) {
            $factors[] = $hours * 60;
        }

        $product = $movement->experienceBase;
        foreach ($factors as $factor) {
            // Zero leaves the product: a dip with no added load still earns by its reps.
            if ($factor > 0) {
                $product *= $factor;
            }
        }

        // A set measuring nothing — none of its measures recorded — earns nothing, not the bare base.
        return [] === array_filter($factors, static fn (float $factor): bool => $factor > 0) ? 0.0 : $product;
    }

    /** @return array<string, int> stat => experience, the primary first; a stat with nothing is left out */
    private function split(MovementDataModel $movement, int $experience): array
    {
        $secondaries = array_values(array_diff($movement->secondaryStats, [$movement->primaryStat]));
        if ([] === $secondaries) {
            return [$movement->primaryStat => $experience];
        }

        $eachSecondary = intdiv($experience * (100 - self::PRIMARY_PERCENT), 100 * count($secondaries));
        $shares = [$movement->primaryStat => $experience - $eachSecondary * count($secondaries)];
        foreach ($secondaries as $secondary) {
            $shares[$secondary] = $eachSecondary;
        }

        return array_filter($shares, static fn (int $share): bool => $share > 0);
    }
}
