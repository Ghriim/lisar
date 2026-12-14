<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\OutputFactory\Training;

use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\DataModel\Training\MovementFamilyDataModel;
use App\Domain\DTO\Output\Training\PersonalBestRecordDataOutput;
use App\Domain\Factory\OutputFactory\Training\PersonalBestOutputFactory;
use App\Domain\Registry\Training\PersonalBestKindRegistry as Kind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ObjectMapper\ObjectMapper;
use Symfony\Component\PropertyAccess\PropertyAccess;

use function array_map;

/** The board lists every record there is to win, beaten or not yet, in the order records are listed in. */
final class PersonalBestOutputFactoryTest extends TestCase
{
    /** @return iterable<string, array{array{bool, bool, bool, bool}, list<string>}> reps, load, duration, distance */
    public static function measures(): iterable
    {
        yield 'reps and a load' => [[true, true, false, false], [
            Kind::MAX_SET_VOLUME, Kind::MAX_WORKOUT_VOLUME, Kind::ESTIMATED_ONE_REP_MAX,
            '1RM', '3RM', '5RM', '8RM', '10RM', '12RM',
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
    public function testAMovementNeverDoneListsTheRecordsOfWhatItTracks(array $measures, array $expected): void
    {
        $movement = $this->buildMovement();
        [$movement->tracksReps, $movement->tracksWeight, $movement->tracksDuration, $movement->tracksDistance] = $measures;

        $board = $this->factory()->buildBoard([], [$movement]);

        self::assertSame($expected, $this->labelsOf($board->movements[0]->records));
    }

    public function testAWholeWorkoutHasThreeRecordsToWin(): void
    {
        $board = $this->factory()->buildBoard([], []);

        self::assertSame(
            [Kind::MAX_SESSION_VOLUME, Kind::MAX_SESSION_SETS, Kind::LONGEST_SESSION],
            $this->labelsOf($board->sessions),
        );
    }

    /**
     * @param list<PersonalBestRecordDataOutput> $records
     *
     * @return list<string>
     */
    private function labelsOf(array $records): array
    {
        return array_map(
            static fn (PersonalBestRecordDataOutput $record): string => match ($record->kind) {
                Kind::MAX_WEIGHT_FOR_REPS => $record->tier.'RM',
                Kind::BEST_TIME_FOR_DISTANCE => $record->tier.' m',
                default => $record->kind,
            },
            $records,
        );
    }

    private function buildMovement(): MovementDataModel
    {
        $family = new MovementFamilyDataModel();
        $family->id = 1;
        $family->name = 'Squat';
        $family->isActive = true;

        $movement = new MovementDataModel();
        $movement->id = 1;
        $movement->name = 'Back squat';
        $movement->isActive = true;
        $movement->movementFamily = $family;

        return $movement;
    }

    private function factory(): PersonalBestOutputFactory
    {
        return new PersonalBestOutputFactory(new ObjectMapper(propertyAccessor: PropertyAccess::createPropertyAccessor()));
    }
}
