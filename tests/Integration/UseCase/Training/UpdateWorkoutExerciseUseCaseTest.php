<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Training\UpdateWorkoutExerciseDataInput;
use App\Domain\DTO\Output\Training\WorkoutDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;
use App\Domain\Validation\Validator\Training\UpdateWorkoutExerciseValidator;
use App\Fixtures\Training\MovementFixtures;
use App\Fixtures\Training\WorkoutFixtures;
use App\Tests\Integration\QueryCountTrait;
use App\UseCase\Training\GetWorkoutUseCase;
use App\UseCase\Training\UpdateWorkoutExerciseUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Correcting a movement of a workout: its note and its rest. */
final class UpdateWorkoutExerciseUseCaseTest extends KernelTestCase
{
    use QueryCountTrait;
    use WorkoutTestTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadWorkoutFixtures();
    }

    public function testTheRestOfAMovementIsCorrectedThenCleared(): void
    {
        $workout = $this->addBlock($this->start(), MovementFixtures::PUSH_UP);
        $exerciseId = $workout->blocks[0]->exercises[0]->id;
        $update = fn (UpdateWorkoutExerciseDataInput $input): WorkoutDataOutput => $this->useCase(UpdateWorkoutExerciseUseCase::class)->execute(
            $this->currentUser($this->idOf($this->alice)), $workout->id, $exerciseId, $input,
        );

        $corrected = $update(new UpdateWorkoutExerciseDataInput('Coudes serrés', 120));
        self::assertSame(120, $corrected->blocks[0]->exercises[0]->restInSeconds);

        // The window sends both fields: a rest left empty is no rest.
        $cleared = $update(new UpdateWorkoutExerciseDataInput('Coudes serrés'));
        self::assertNull($cleared->blocks[0]->exercises[0]->restInSeconds);
        self::assertSame('Coudes serrés', $cleared->blocks[0]->exercises[0]->note);
    }

    public function testUpdatingAMovementStaysWithinItsQueryBudget(): void
    {
        $workout = $this->inProgressPush();
        $exerciseId = $workout->blocks[0]->exercises[0]->id;

        $this->assertQueryCountAtMost(
            fn () => $this->currentUser($this->idOf($this->alice)),
            fn (UserDataModel $currentUser) => $this->useCase(UpdateWorkoutExerciseUseCase::class)->execute($currentUser, $workout->id, $exerciseId, new UpdateWorkoutExerciseDataInput('Coudes serrés', 90)),
        );
    }

    /** Finished days ago, the seeded workout is frozen: refused on that alone. */
    public function testItRefusesAFrozenWorkout(): void
    {
        $workoutId = $this->getReference(WorkoutFixtures::ALICE_FINISHED, WorkoutDataModel::class)->id ?? 0;
        $workout = $this->useCase(GetWorkoutUseCase::class)->execute($this->currentUser($this->aliceId), $workoutId);

        try {
            $this->useCase(UpdateWorkoutExerciseUseCase::class)->execute($this->currentUser($this->aliceId), $workout->id, $workout->blocks[0]->exercises[0]->id, new UpdateWorkoutExerciseDataInput('Coudes serrés'));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateWorkoutExerciseValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['workout' => [WorkoutNotFrozenConstraint::FROZEN]], $exception->violations);
        }
    }
}
