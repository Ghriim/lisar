<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Training\WorkoutBlockDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetCreatedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetUpdatedEvent;
use App\Domain\DTO\Event\Training\WorkoutUpdatedEvent;
use App\Domain\DTO\Input\Training\AddWorkoutSetDataInput;
use App\Domain\DTO\Input\Training\UpdateWorkoutDataInput;
use App\Domain\DTO\Input\Training\UpdateWorkoutSetDataInput;
use App\Domain\DTO\Output\Training\WorkoutDataOutput;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Infrastructure\EventHandler\Gamification\EarnWorkoutExperienceEventHandler;
use App\Tests\Integration\Infrastructure\EventHandler\EventHandlerTestTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\UseCase\Training\WorkoutTestTrait;
use App\UseCase\Training\DeleteWorkoutBlockUseCase;
use App\UseCase\Training\DeleteWorkoutSetUseCase;
use App\UseCase\Training\DeleteWorkoutUseCase;
use App\UseCase\Training\UpdateWorkoutSetUseCase;
use App\UseCase\Training\UpdateWorkoutUseCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A workout earns when it is finished, and follows its corrections the day it was finished. Every
 * seeded movement's base is 1, and the barbell bench press feeds Strength alone: a set of 8 × 60 kg
 * earns 480; finishing adds 50 to Volonté. What Alice earned before the test — her seeded workout —
 * is left out of what is compared.
 */
final class EarnWorkoutExperienceEventHandlerTest extends KernelTestCase
{
    use EventHandlerTestTrait;
    use QueryCountTrait;
    use WorkoutTestTrait;

    /** @var array<string, int> */
    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadWorkoutFixtures();
        $this->before = $this->experience();
    }

    public function testFinishingEarnsWhatTheMovementsAndTheBonusAreWorth(): void
    {
        $workout = $this->withHandlers(fn () => $this->addDoneSet($this->benchWorkout(), new AddWorkoutSetDataInput(reps: 8, weightInKilograms: 60.0)));

        $event = $this->eventRaisedBy(WorkoutUpdatedEvent::class, fn () => $this->finish($workout));

        self::assertTrue($event->finishes);
        $this->handle($event);
        self::assertSame([StatRegistry::STRENGTH => 480, StatRegistry::WILLPOWER => 50], $this->earned());
    }

    /** A set ticked while the workout runs earns nothing yet: it all comes at the end. */
    public function testAWorkoutInProgressEarnsNothing(): void
    {
        $workout = $this->withHandlers(fn () => $this->benchWorkout());

        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(WorkoutSetCreatedEvent::class, fn () => $this->addSet($workout, new AddWorkoutSetDataInput(reps: 8, weightInKilograms: 60.0))),
            fn (EventInterface $event) => $this->handle($event),
            max: 0,
        );
        self::assertSame([], $this->earned());
    }

    /** Renamed, not finished: what it earned stays, without a query. */
    public function testRenamingAFinishedWorkoutMovesNothing(): void
    {
        $workout = $this->finishedBenchWorkout();

        $event = $this->eventRaisedBy(WorkoutUpdatedEvent::class, fn () => $this->useCase(UpdateWorkoutUseCase::class)->execute(
            $this->currentUser($this->aliceId), $workout->id, new UpdateWorkoutDataInput('Pecs'),
        ));

        $this->assertQueryCountAtMost(fn () => $event, fn (EventInterface $event) => $this->handle($event), max: 0);
        self::assertSame([StatRegistry::STRENGTH => 480, StatRegistry::WILLPOWER => 50], $this->earned());
    }

    public function testASetAddedTheDayItWasFinishedEarnsToo(): void
    {
        $workout = $this->finishedBenchWorkout();

        $this->handle($this->eventRaisedBy(WorkoutSetCreatedEvent::class, fn () => $this->addSet($workout, new AddWorkoutSetDataInput(reps: 5, weightInKilograms: 70.0))));

        self::assertSame([StatRegistry::STRENGTH => 480 + 350, StatRegistry::WILLPOWER => 50], $this->earned());
    }

    public function testASetCorrectedTheDayItWasFinishedEarnsAgainByWhatItNowHolds(): void
    {
        $workout = $this->finishedBenchWorkout();

        $this->handle($this->eventRaisedBy(WorkoutSetUpdatedEvent::class, fn () => $this->useCase(UpdateWorkoutSetUseCase::class)->execute(
            $this->currentUser($this->aliceId), $workout->id, $this->lastSet($workout)->id, new UpdateWorkoutSetDataInput(reps: 8, weightInKilograms: 50.0),
        )));

        self::assertSame([StatRegistry::STRENGTH => 400, StatRegistry::WILLPOWER => 50], $this->earned());
    }

    public function testASetRemovedTheDayItWasFinishedTakesItsShareBack(): void
    {
        $workout = $this->withHandlers(fn () => $this->addSet($this->finishedBenchWorkout(), new AddWorkoutSetDataInput(reps: 5, weightInKilograms: 70.0)));

        $this->handle($this->eventRaisedBy(WorkoutSetDeletedEvent::class, fn () => $this->useCase(DeleteWorkoutSetUseCase::class)->execute(
            $this->currentUser($this->aliceId), $workout->id, $this->lastSet($workout)->id,
        )));

        self::assertSame([StatRegistry::STRENGTH => 480, StatRegistry::WILLPOWER => 50], $this->earned());
    }

    /** Its movements gone, a workout still earns the 50 of having gone to train. */
    public function testABlockRemovedTheDayItWasFinishedTakesItsShareBack(): void
    {
        $workout = $this->finishedBenchWorkout();

        $this->handle($this->eventRaisedBy(WorkoutBlockDeletedEvent::class, fn () => $this->useCase(DeleteWorkoutBlockUseCase::class)->execute(
            $this->currentUser($this->aliceId), $workout->id, $workout->blocks[0]->id,
        )));

        self::assertSame([StatRegistry::WILLPOWER => 50], $this->earned());
    }

    /** Through the database: the gains go with the workout. */
    public function testDeletingAFinishedWorkoutTakesBackAllItEarned(): void
    {
        $workout = $this->finishedBenchWorkout();

        $this->withHandlers(fn () => $this->useCase(DeleteWorkoutUseCase::class)->execute($this->currentUser($this->aliceId), $workout->id));

        self::assertSame([], $this->earned());
    }

    public function testEarningStaysWithinItsQueryBudget(): void
    {
        $workout = $this->withHandlers(fn () => $this->addDoneSet($this->benchWorkout(), new AddWorkoutSetDataInput(reps: 8, weightInKilograms: 60.0)));

        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(WorkoutUpdatedEvent::class, fn () => $this->finish($workout)),
            fn (EventInterface $event) => $this->handle($event),
            // One INSERT per stat earned in: Strength and Volonté.
            max: 2,
        );
    }

    public function testEarningAgainStaysWithinItsQueryBudget(): void
    {
        $workout = $this->finishedBenchWorkout();

        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(WorkoutSetCreatedEvent::class, fn () => $this->addSet($workout, new AddWorkoutSetDataInput(reps: 5, weightInKilograms: 70.0))),
            fn (EventInterface $event) => $this->handle($event),
            // One DELETE whatever the number of gains, then one INSERT per stat earned in.
            max: 3,
        );
    }

    private function handler(): EarnWorkoutExperienceEventHandler
    {
        return self::getContainer()->get(EarnWorkoutExperienceEventHandler::class);
    }

    /** A bench press workout, one set of 8 × 60 kg, finished just now with every handler on. */
    private function finishedBenchWorkout(): WorkoutDataOutput
    {
        return $this->withHandlers(fn () => $this->finish($this->addDoneSet($this->benchWorkout(), new AddWorkoutSetDataInput(reps: 8, weightInKilograms: 60.0))));
    }

    /**
     * What was earned since the test began, by stat.
     *
     * @return array<string, int>
     */
    private function earned(): array
    {
        $earned = [];
        foreach ($this->experience() + array_fill_keys(array_keys($this->before), 0) as $stat => $experience) {
            $delta = $experience - ($this->before[$stat] ?? 0);
            if (0 !== $delta) {
                $earned[$stat] = $delta;
            }
        }
        ksort($earned);

        return $earned;
    }

    /** @return array<string, int> */
    private function experience(): array
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ExperienceGainProviderGateway::class)->sumByStatForOwner($this->currentUser($this->aliceId));
    }
}
