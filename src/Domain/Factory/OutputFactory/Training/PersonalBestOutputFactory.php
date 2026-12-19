<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Training;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\DataModel\Training\PersonalBestDataModel;
use App\Domain\DTO\Output\Training\MovementPersonalBestsDataOutput;
use App\Domain\DTO\Output\Training\PersonalBestBoardDataOutput;
use App\Domain\DTO\Output\Training\PersonalBestDataOutput;
use App\Domain\DTO\Output\Training\PersonalBestRecordDataOutput;
use App\Domain\Registry\Training\PersonalBestKindRegistry as Kind;
use App\Domain\Registry\Training\PersonalBestTierRegistry as Tier;

use function array_search;
use function strcmp;
use function usort;

final readonly class PersonalBestOutputFactory
{
    /**
     * In the order records are listed in.
     *
     * @param iterable<PersonalBestDataModel> $rows
     *
     * @return list<PersonalBestDataOutput>
     */
    public function buildMany(iterable $rows): array
    {
        $outputs = [];
        foreach ($rows as $row) {
            $outputs[] = $this->buildOne($row);
        }
        usort($outputs, fn (PersonalBestDataOutput $a, PersonalBestDataOutput $b): int => $this->compare($a->kind, $a->tier, $b->kind, $b->tier));

        return $outputs;
    }

    public function buildOne(PersonalBestDataModel $row): PersonalBestDataOutput
    {
        $output = new PersonalBestDataOutput();
        $output->id = (int) $row->id;
        $output->kind = $row->kind;
        $output->tier = $row->tier;
        $output->value = $row->value;
        $output->movementId = $row->movement?->id;
        $output->movementName = $row->movement?->name;
        $output->workoutId = (int) $row->workout->id;
        $output->setId = $row->set?->id;
        $output->achievedAt = DateDataTransformer::dateToString($row->achievedAt);

        return $output;
    }

    /**
     * @param list<PersonalBestDataModel> $rows    every row of the account, oldest first
     * @param list<MovementDataModel>     $offered the movements on offer, listed even without records
     */
    public function buildBoard(array $rows, array $offered): PersonalBestBoardDataOutput
    {
        /** @var array<string, list<PersonalBestDataModel>> $sessionRecords */
        $sessionRecords = [];
        /** @var array<int, array<string, list<PersonalBestDataModel>>> $movementRecords */
        $movementRecords = [];
        /** @var array<int, MovementDataModel> $movements */
        $movements = [];

        foreach ($offered as $movement) {
            $movements[(int) $movement->id] = $movement;
            $movementRecords[(int) $movement->id] = [];
        }

        foreach ($rows as $row) {
            $key = $row->kind.'|'.($row->tier ?? '');
            if (null === $row->movement) {
                $sessionRecords[$key][] = $row;
                continue;
            }

            $movements[(int) $row->movement->id] = $row->movement;
            $movementRecords[(int) $row->movement->id][$key][] = $row;
        }

        $board = new PersonalBestBoardDataOutput();
        $board->sessions = $this->buildRecords($sessionRecords, $this->possibleForSessions());

        foreach ($movements as $id => $movement) {
            $output = new MovementPersonalBestsDataOutput();
            $output->movementId = $id;
            $output->movementName = $movement->name;
            $output->movementFamilyId = (int) $movement->movementFamily->id;
            $output->movementFamilyName = $movement->movementFamily->name;
            $output->isOffered = $movement->isOffered();
            $output->records = $this->buildRecords($movementRecords[$id] ?? [], $this->possibleForMovement($movement));
            $board->movements[] = $output;
        }

        usort($board->movements, static fn (MovementPersonalBestsDataOutput $a, MovementPersonalBestsDataOutput $b): int => [$a->movementFamilyName, $a->movementName, $a->movementId] <=> [$b->movementFamilyName, $b->movementName, $b->movementId]);

        return $board;
    }

    /**
     * Every record there is to win, those not beaten yet without a value, then any beaten beyond
     * those — the distance for each load carried, or a kind the movement tracked once.
     *
     * @param array<string, list<PersonalBestDataModel>> $progressions each record's rows, oldest first
     * @param list<array{string, float|null}>            $possible     every kind and tier there is to win
     *
     * @return list<PersonalBestRecordDataOutput>
     */
    private function buildRecords(array $progressions, array $possible): array
    {
        $records = [];
        foreach ($progressions as $rows) {
            $record = new PersonalBestRecordDataOutput();
            foreach ($rows as $row) {
                $record->progression[] = $this->buildOne($row);
            }
            $current = $record->progression[count($record->progression) - 1];
            $record->current = $current;
            $record->kind = $current->kind;
            $record->tier = $current->tier;
            $records[$record->kind.'|'.($record->tier ?? '')] = $record;
        }

        foreach ($possible as [$kind, $tier]) {
            if (true === isset($records[$kind.'|'.($tier ?? '')])) {
                continue;
            }

            $record = new PersonalBestRecordDataOutput();
            $record->kind = $kind;
            $record->tier = $tier;
            $records[$kind.'|'.($tier ?? '')] = $record;
        }

        $records = array_values($records);

        usort($records, fn (PersonalBestRecordDataOutput $a, PersonalBestRecordDataOutput $b): int => $this->compare($a->kind, $a->tier, $b->kind, $b->tier));

        return $records;
    }

    /**
     * Every record a movement has to win, beaten or not yet, from the measures it tracks — the
     * same reading as PersonalBestDataModelFactory's. In the order records are listed in.
     *
     * The distance carried for each load has no fixed tiers — they are the loads logged — so it is
     * never one to win ahead: it appears once a load was carried.
     *
     * @return list<array{string, float|null}> each kind, and its tier if it has one
     */
    private function possibleForMovement(MovementDataModel $movement): array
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

    /**
     * The records of whole workouts, every one to win from the first.
     *
     * @return list<array{string, null}>
     */
    private function possibleForSessions(): array
    {
        return [
            [Kind::MAX_SESSION_VOLUME, null],
            [Kind::MAX_SESSION_SETS, null],
            [Kind::LONGEST_SESSION, null],
        ];
    }

    private function compare(string $kindA, ?float $tierA, string $kindB, ?float $tierB): int
    {
        $rankA = array_search($kindA, Kind::ALL, true);
        $rankB = array_search($kindB, Kind::ALL, true);

        return [$rankA, $tierA ?? 0.0] <=> [$rankB, $tierB ?? 0.0] ?: strcmp($kindA, $kindB);
    }
}
