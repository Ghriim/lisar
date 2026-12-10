<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\Registry\Training\PersonalBestKindRegistry as Kind;
use App\Domain\Registry\Training\PersonalBestTierRegistry as Tier;

/**
 * Every record there is to win, beaten or not yet: a movement's, from the measures it tracks — the
 * same reading as PersonalBestDataModelFactory's — and those of whole workouts. In the order records
 * are listed in.
 *
 * The distance carried for each load has no fixed tiers — they are the loads logged — so it is
 * never one to win ahead: it appears once a load was carried.
 */
final readonly class PossiblePersonalBests
{
    /** @return list<array{string, float|null}> each kind, and its tier if it has one */
    public function forMovement(MovementDataModel $movement): array
    {
        $reps = $movement->tracksReps;
        $weight = $movement->tracksWeight;
        $duration = $movement->tracksDuration;
        $distance = $movement->tracksDistance;

        $possible = [];
        // With reps, the heaviest load is the 1RM: its own record would only repeat it.
        if (true === $weight && false === $reps) {
            $possible[] = [Kind::MAX_WEIGHT, null];
        }
        if (true === $reps && true === $weight) {
            foreach (Tier::REPS as $tier) {
                $possible[] = [Kind::MAX_WEIGHT_FOR_REPS, (float) $tier];
            }
            $possible[] = [Kind::ESTIMATED_ONE_REP_MAX, null];
            $possible[] = [Kind::MAX_SET_VOLUME, null];
            $possible[] = [Kind::MAX_WORKOUT_VOLUME, null];
        }
        if (true === $reps && false === $weight) {
            $possible[] = [Kind::MAX_REPS, null];
            $possible[] = [Kind::MAX_WORKOUT_REPS, null];
        }
        if (true === $duration && false === $distance) {
            $possible[] = [Kind::MAX_DURATION, null];
            $possible[] = [Kind::MAX_WORKOUT_DURATION, null];
        }
        if (true === $distance && false === $weight) {
            $possible[] = [Kind::MAX_DISTANCE, null];
            $possible[] = [Kind::MAX_WORKOUT_DISTANCE, null];
        }
        if (true === $distance && true === $duration && false === $weight) {
            foreach (Tier::DISTANCES_IN_METRES as $tier) {
                $possible[] = [Kind::BEST_TIME_FOR_DISTANCE, (float) $tier];
            }
            $possible[] = [Kind::BEST_PACE, null];
        }

        return $possible;
    }

    /** @return list<array{string, null}> */
    public function forSessions(): array
    {
        return [
            [Kind::MAX_SESSION_VOLUME, null],
            [Kind::MAX_SESSION_SETS, null],
            [Kind::LONGEST_SESSION, null],
        ];
    }
}
