<?php

declare(strict_types=1);

namespace App\UseCase\Training;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutExerciseDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Training\UpdateWorkoutExerciseDataInput;
use App\Domain\DTO\Output\Training\WorkoutDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Training\WorkoutOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Persister\Training\WorkoutExercisePersisterGateway;
use App\Domain\Gateway\Provider\Training\WorkoutExerciseProviderGateway;
use App\Domain\Gateway\Provider\Training\WorkoutProviderGateway;
use App\Domain\Validation\Validator\Training\UpdateWorkoutExerciseValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/**
 * The note on a movement as done in one workout, and the rest planned after each of its sets.
 */
final readonly class UpdateWorkoutExerciseUseCase implements UseCaseInterface
{
    public function __construct(
        private DayClockContractGateway $clock,
        private UpdateWorkoutExerciseValidator $validator,
        private WorkoutProviderGateway $workoutProviderGateway,
        private WorkoutExerciseProviderGateway $workoutExerciseProviderGateway,
        private WorkoutExercisePersisterGateway $workoutExercisePersisterGateway,
        private WorkoutOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $workoutId, int $exerciseId, UpdateWorkoutExerciseDataInput $input): WorkoutDataOutput
    {
        $workout = $this->workoutProviderGateway->findOneById($workoutId);
        if (null === $workout) {
            throw new DataModelNotFoundException(WorkoutDataModel::class);
        }

        $exercise = $this->workoutExerciseProviderGateway->findOneById($exerciseId);
        if (null === $exercise) {
            throw new DataModelNotFoundException(WorkoutExerciseDataModel::class);
        }

        $this->validator->validate($currentUser, $workout, $exercise, $input, $this->clock->today());

        $exercise->note = $input->getNote();
        $exercise->restInSeconds = $input->restInSeconds;
        $this->workoutExercisePersisterGateway->update($exercise);

        return $this->outputFactory->buildOne($workout);
    }
}
