<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Event\Training\WorkoutUpdatedEvent;
use App\Domain\DTO\Input\Training\UpdateWorkoutDataInput;
use App\Domain\DTO\Input\Training\UpdateWorkoutExerciseDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;
use App\Domain\Validation\Validator\Training\UpdateWorkoutValidator;
use App\Fixtures\Training\MovementFixtures;
use App\Fixtures\Training\WorkoutFixtures;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\UseCase\Training\GetWorkoutUseCase;
use App\UseCase\Training\UpdateWorkoutExerciseUseCase;
use App\UseCase\Training\UpdateWorkoutUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Naming, noting and rating a workout, in progress or finished. */
final class UpdateWorkoutUseCaseTest extends KernelTestCase
{
    use QueryCountTrait;
    use WorkoutTestTrait;
    use RecordedEventsTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadWorkoutFixtures();
    }

    public function testItNotesAWorkoutAndAMovement(): void
    {
        $workout = $this->addBlock($this->start(), MovementFixtures::PUSH_UP);

        $this->useCase(UpdateWorkoutExerciseUseCase::class)->execute(
            $this->currentUser($this->idOf($this->alice)), $workout->id, $workout->blocks[0]->exercises[0]->id, new UpdateWorkoutExerciseDataInput('Coudes serrés'),
        );
        $output = $this->useCase(UpdateWorkoutUseCase::class)->execute(
            $this->currentUser($this->idOf($this->alice)), $workout->id, new UpdateWorkoutDataInput('Haut du corps', 'Bonne énergie', 5),
        );

        self::assertSame('Haut du corps', $output->name);
        self::assertSame('Bonne énergie', $output->note);
        self::assertSame(5, $output->feeling);
        self::assertSame('Coudes serrés', $output->blocks[0]->exercises[0]->note);
        self::assertSame($workout->startedAt, $output->startedAt);
    }

    public function testUpdatingAWorkoutRaisesItsEvent(): void
    {
        $workout = $this->start();

        $this->useCase(UpdateWorkoutUseCase::class)->execute($this->currentUser($this->aliceId), $workout->id, new UpdateWorkoutDataInput('Jambes'));

        $event = $this->assertEventRaised(WorkoutUpdatedEvent::class);
        self::assertSame('Jambes', $event->workout->name);
        // Renamed, not finished: neither its length nor its day moves.
        self::assertFalse($event->finishes);
    }

    public function testUpdatingAWorkoutStaysWithinItsQueryBudget(): void
    {
        $this->finishTheSeededWorkoutToday();
        $workoutId = $this->getReference(WorkoutFixtures::ALICE_FINISHED, WorkoutDataModel::class)->id ?? 0;

        $this->assertQueryCountAtMost(
            fn () => $this->currentUser($this->idOf($this->alice)),
            fn (UserDataModel $currentUser) => $this->useCase(UpdateWorkoutUseCase::class)->execute($currentUser, $workoutId, new UpdateWorkoutDataInput('Push lourd', 'Bonne séance', 4)),
        );
    }

    /** Finished days ago, the seeded workout is frozen: refused on that alone. */
    public function testItRefusesAFrozenWorkout(): void
    {
        $workoutId = $this->getReference(WorkoutFixtures::ALICE_FINISHED, WorkoutDataModel::class)->id ?? 0;
        $workout = $this->useCase(GetWorkoutUseCase::class)->execute($this->currentUser($this->aliceId), $workoutId);

        try {
            $this->useCase(UpdateWorkoutUseCase::class)->execute($this->currentUser($this->aliceId), $workout->id, new UpdateWorkoutDataInput('Jambes'));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateWorkoutValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['workout' => [WorkoutNotFrozenConstraint::FROZEN]], $exception->violations);
        }
    }
}
