<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Evaluator\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutBlockDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutExerciseDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutSetDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Evaluator\Gamification\WorkoutXpEvaluator;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Infrastructure\Clock\DayClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * A set earns its movement's base × every measure it tracks — kg, km, minutes, and km × km/h for
 * distance and duration together; a movement's sets are added up and rounded down, then shared
 * out between its stats; finishing adds 50 to Volonté. The examples are the product page's.
 */
final class WorkoutXpEvaluatorTest extends TestCase
{
    private const string NOW = '2026-12-13T10:00:00+00:00';

    private WorkoutXpEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $clock = new DayClock(new MockClock(new DateTimeImmutable(self::NOW)), 'Europe/Paris');
        $this->evaluator = new WorkoutXpEvaluator(new ExperienceGainDataModelFactory(), $clock);
    }

    public function testRepsAloneMultiplyTheBase(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(2.0, reps: true), [['reps' => 20]]);

        self::assertSame([StatRegistry::STRENGTH => 40, StatRegistry::WILLPOWER => 50], $this->byStat($workout));
    }

    /** 0.05 × 10 × 80 is 40, not the 39 a float a hair under it would round down to. */
    public function testRepsAndWeightMultiplyTheBase(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(0.05, reps: true, weight: true), [['reps' => 10, 'weight' => 80.0]]);

        self::assertSame(40, $this->byStat($workout)[StatRegistry::STRENGTH]);
    }

    public function testADurationAloneCountsInMinutes(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(20.0, duration: true), [['duration' => 90]]);

        self::assertSame(30, $this->byStat($workout)[StatRegistry::STRENGTH]);
    }

    public function testADistanceAloneCountsInKilometres(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(1.0, distance: true), [['distance' => 5000]]);

        self::assertSame(5, $this->byStat($workout)[StatRegistry::STRENGTH]);
    }

    /** 5 km in 30 minutes is 5 × 10 km/h; the same 5 km in 25 minutes, 5 × 12. */
    public function testDistanceAndDurationTogetherCountAsDistanceTimesSpeed(): void
    {
        $slow = $this->workout();
        $this->addSets($slow, $this->movement(1.0, duration: true, distance: true), [['distance' => 5000, 'duration' => 1800]]);
        $fast = $this->workout();
        $this->addSets($fast, $this->movement(1.0, duration: true, distance: true), [['distance' => 5000, 'duration' => 1500]]);

        self::assertSame(50, $this->byStat($slow)[StatRegistry::STRENGTH]);
        self::assertSame(60, $this->byStat($fast)[StatRegistry::STRENGTH]);
    }

    /** A dip with no added load earns by its reps; with 10 kg, ten times that. */
    public function testAWeightAtZeroLeavesTheProduct(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(2.0, reps: true, weight: true), [['reps' => 10, 'weight' => 0.0]]);
        $loaded = $this->workout();
        $this->addSets($loaded, $this->movement(2.0, reps: true, weight: true), [['reps' => 10, 'weight' => 10.0]]);

        self::assertSame(20, $this->byStat($workout)[StatRegistry::STRENGTH]);
        self::assertSame(200, $this->byStat($loaded)[StatRegistry::STRENGTH]);
    }

    public function testASetNotDoneEarnsNothing(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(2.0, reps: true), [['reps' => 20], ['reps' => 20, 'complete' => false]]);

        self::assertSame(40, $this->byStat($workout)[StatRegistry::STRENGTH]);
    }

    /** 0.3 × 5 is 1.5 a set: three sets earn 4, not three times 1. */
    public function testAMovementsSetsAreAddedUpBeforeRoundingDown(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(0.3, reps: true), [['reps' => 5], ['reps' => 5], ['reps' => 5]]);

        self::assertSame(4, $this->byStat($workout)[StatRegistry::STRENGTH]);
    }

    /** The same movement twice is two entries: 1.5 rounded down, twice. */
    public function testTheSameMovementTwiceIsRoundedOnEachEntry(): void
    {
        $workout = $this->workout();
        $movement = $this->movement(0.3, reps: true);
        $this->addSets($workout, $movement, [['reps' => 5]]);
        $this->addSets($workout, $movement, [['reps' => 5]]);

        self::assertSame(2, $this->byStat($workout)[StatRegistry::STRENGTH]);
    }

    public function testAMovementsExperienceIsSharedOutBetweenItsStats(): void
    {
        $workout = $this->workout();
        $movement = $this->movement(1.0, reps: true);
        $movement->secondaryStats = [StatRegistry::ENDURANCE, StatRegistry::AGILITY];
        $this->addSets($workout, $movement, [['reps' => 100]]);

        self::assertSame(
            [StatRegistry::STRENGTH => 70, StatRegistry::ENDURANCE => 15, StatRegistry::AGILITY => 15, StatRegistry::WILLPOWER => 50],
            $this->byStat($workout),
        );
    }

    public function testOneSecondaryTakesThirtyPercent(): void
    {
        $workout = $this->workout();
        $movement = $this->movement(1.0, reps: true);
        $movement->secondaryStats = [StatRegistry::ENDURANCE];
        $this->addSets($workout, $movement, [['reps' => 100]]);

        self::assertSame([StatRegistry::STRENGTH => 70, StatRegistry::ENDURANCE => 30, StatRegistry::WILLPOWER => 50], $this->byStat($workout));
    }

    /** 15 % of 11 is 1.65: each secondary takes 1, and the primary what is left — nothing lost nor made up. */
    public function testRoundingGoesToThePrimary(): void
    {
        $workout = $this->workout();
        $movement = $this->movement(1.0, reps: true);
        $movement->secondaryStats = [StatRegistry::ENDURANCE, StatRegistry::AGILITY];
        $this->addSets($workout, $movement, [['reps' => 11]]);

        self::assertSame(
            [StatRegistry::STRENGTH => 9, StatRegistry::ENDURANCE => 1, StatRegistry::AGILITY => 1, StatRegistry::WILLPOWER => 50],
            $this->byStat($workout),
        );
    }

    /** Too little to share: a secondary with nothing is left out. */
    public function testASecondaryWithNothingIsLeftOut(): void
    {
        $workout = $this->workout();
        $movement = $this->movement(1.0, reps: true);
        $movement->secondaryStats = [StatRegistry::ENDURANCE, StatRegistry::AGILITY];
        $this->addSets($workout, $movement, [['reps' => 2]]);

        self::assertSame([StatRegistry::STRENGTH => 2, StatRegistry::WILLPOWER => 50], $this->byStat($workout));
    }

    public function testMovementsFeedingTheSameStatAreAddedUp(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(2.0, reps: true), [['reps' => 20]]);
        $this->addSets($workout, $this->movement(20.0, duration: true), [['duration' => 90]]);

        self::assertSame([StatRegistry::STRENGTH => 70, StatRegistry::WILLPOWER => 50], $this->byStat($workout));
    }

    /** Going to train earns, whatever the movements are worth. */
    public function testFinishingEarnsFiftyToWillpower(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(0.01, reps: true), [['reps' => 1]]);

        self::assertSame([StatRegistry::WILLPOWER => 50], $this->byStat($workout));
    }

    public function testTheGainsAreTheWorkoutsAndEarnedWhenItWasFinished(): void
    {
        $workout = $this->workout();
        $this->addSets($workout, $this->movement(2.0, reps: true), [['reps' => 20]]);

        foreach ($this->evaluator->evaluate($workout) as $gain) {
            self::assertSame($workout, $gain->workout);
            self::assertSame($workout->owner, $gain->owner);
            self::assertEquals($workout->finishedAt, $gain->earnedAt);
        }
    }

    public function testAWorkoutNotFinishedYetIsAnsweredAsFinishedNow(): void
    {
        $workout = $this->workout();
        $workout->finishedAt = null;

        self::assertEquals(new DateTimeImmutable(self::NOW), $this->evaluator->evaluate($workout)[0]->earnedAt);
    }

    /** @return array<string, int> */
    private function byStat(WorkoutDataModel $workout): array
    {
        $byStat = [];
        foreach ($this->evaluator->evaluate($workout) as $gain) {
            self::assertInstanceOf(ExperienceGainDataModel::class, $gain);
            $byStat[$gain->stat] = $gain->amount;
        }

        return $byStat;
    }

    private function workout(): WorkoutDataModel
    {
        $workout = new WorkoutDataModel();
        $workout->owner = new UserDataModel();
        $workout->startedAt = new DateTimeImmutable('2026-12-13T08:00:00+00:00');
        $workout->finishedAt = new DateTimeImmutable('2026-12-13T09:00:00+00:00');

        return $workout;
    }

    private function movement(float $base, bool $reps = false, bool $weight = false, bool $duration = false, bool $distance = false): MovementDataModel
    {
        $movement = new MovementDataModel();
        $movement->experienceBase = $base;
        $movement->tracksReps = $reps;
        $movement->tracksWeight = $weight;
        $movement->tracksDuration = $duration;
        $movement->tracksDistance = $distance;
        $movement->primaryStat = StatRegistry::STRENGTH;

        return $movement;
    }

    /** @param list<array{reps?: int, weight?: float, duration?: int, distance?: int, complete?: bool}> $sets */
    private function addSets(WorkoutDataModel $workout, MovementDataModel $movement, array $sets): void
    {
        $block = new WorkoutBlockDataModel();
        $block->workout = $workout;
        $workout->blocks->add($block);

        $exercise = new WorkoutExerciseDataModel();
        $exercise->block = $block;
        $exercise->movement = $movement;
        $block->exercises->add($exercise);

        foreach ($sets as $measures) {
            $set = new WorkoutSetDataModel();
            $set->exercise = $exercise;
            $set->reps = $measures['reps'] ?? null;
            $set->weightInKilograms = $measures['weight'] ?? null;
            $set->durationInSeconds = $measures['duration'] ?? null;
            $set->distanceInMetres = $measures['distance'] ?? null;
            $set->isComplete = $measures['complete'] ?? true;
            $exercise->sets->add($set);
        }
    }
}
