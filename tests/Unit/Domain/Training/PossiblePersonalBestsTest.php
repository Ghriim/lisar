<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Training;

use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\Registry\Training\PersonalBestKindRegistry as Kind;
use App\Domain\Training\PossiblePersonalBests;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_map;

final class PossiblePersonalBestsTest extends TestCase
{
    /** @return iterable<string, array{array{bool, bool, bool, bool}, list<string>}> reps, load, duration, distance */
    public static function measures(): iterable
    {
        yield 'reps and a load' => [[true, true, false, false], [
            Kind::MAX_WEIGHT,
            '1RM', '3RM', '5RM', '8RM', '10RM', '12RM',
            Kind::ESTIMATED_ONE_REP_MAX, Kind::MAX_SET_VOLUME, Kind::MAX_WORKOUT_VOLUME,
        ]];
        yield 'reps, no load' => [[true, false, false, false], [Kind::MAX_REPS, Kind::MAX_WORKOUT_REPS]];
        yield 'a duration' => [[false, false, true, false], [Kind::MAX_DURATION, Kind::MAX_WORKOUT_DURATION]];
        yield 'a distance' => [[false, false, false, true], [Kind::MAX_DISTANCE, Kind::MAX_WORKOUT_DISTANCE]];
        yield 'a distance and a duration' => [[false, false, true, true], [
            Kind::MAX_DISTANCE, Kind::MAX_WORKOUT_DISTANCE,
            '1000 m', '5000 m', '10000 m', '21097 m', '42195 m', '50000 m', '100000 m', '150000 m',
            Kind::BEST_PACE,
        ]];
        // The distance for each load has no tier to win ahead: the loads carried are its tiers.
        yield 'a load and a distance' => [[false, true, false, true], [Kind::MAX_WEIGHT]];
    }

    /**
     * @param array{bool, bool, bool, bool} $measures
     * @param list<string>                  $expected
     */
    #[DataProvider('measures')]
    public function testAMovementHasTheRecordsOfWhatItTracks(array $measures, array $expected): void
    {
        $movement = new MovementDataModel();
        [$movement->tracksReps, $movement->tracksWeight, $movement->tracksDuration, $movement->tracksDistance] = $measures;

        self::assertSame($expected, array_map(
            static fn (array $possible): string => match ($possible[0]) {
                Kind::MAX_WEIGHT_FOR_REPS => $possible[1].'RM',
                Kind::BEST_TIME_FOR_DISTANCE => $possible[1].' m',
                default => $possible[0],
            },
            (new PossiblePersonalBests())->forMovement($movement),
        ));
    }

    public function testAWholeWorkoutHasThreeRecords(): void
    {
        self::assertSame(
            [[Kind::MAX_SESSION_VOLUME, null], [Kind::MAX_SESSION_SETS, null], [Kind::LONGEST_SESSION, null]],
            (new PossiblePersonalBests())->forSessions(),
        );
    }
}
