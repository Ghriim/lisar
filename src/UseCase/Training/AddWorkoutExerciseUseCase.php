<?php

declare(strict_types=1);

namespace App\UseCase\Training;

use App\Domain\DTO\DataModel\Training\WorkoutBlockDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutExerciseDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Training\AddWorkoutExerciseDataInput;
use App\Domain\DTO\Output\Training\WorkoutDataOutput;
use App\Domain\Evaluator\Training\NextPositionEvaluator;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Training\WorkoutOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Persister\Training\WorkoutExercisePersisterGateway;
use App\Domain\Gateway\Provider\Training\MovementProviderGateway;
use App\Domain\Gateway\Provider\Training\WorkoutBlockProviderGateway;
use App\Domain\Gateway\Provider\Training\WorkoutProviderGateway;
use App\Domain\Validation\Validator\Training\AddWorkoutExerciseValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/**
 * Adding a movement to a block, after the ones already there — which is how a block becomes a
 * superset. The movement must be offered now.
 */
final readonly class AddWorkoutExerciseUseCase implements UseCaseInterface
{
    public function __construct(
        private DayClockContractGateway $clock,
        private AddWorkoutExerciseValidator $validator,
        private WorkoutProviderGateway $workoutProviderGateway,
        private WorkoutBlockProviderGateway $workoutBlockProviderGateway,
        private MovementProviderGateway $movementProviderGateway,
        private WorkoutExercisePersisterGateway $workoutExercisePersisterGateway,
        private WorkoutOutputFactory $outputFactory,
        private NextPositionEvaluator $nextPositionEvaluator,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $workoutId, int $blockId, AddWorkoutExerciseDataInput $input): WorkoutDataOutput
    {
        $workout = $this->workoutProviderGateway->findOneById($workoutId);
        if (null === $workout) {
            throw new DataModelNotFoundException(WorkoutDataModel::class);
        }

        $block = $this->workoutBlockProviderGateway->findOneById($blockId);
        if (null === $block) {
            throw new DataModelNotFoundException(WorkoutBlockDataModel::class);
        }

        $movement = $this->movementProviderGateway->findOneOfferedById($input->movementId);
        $this->validator->validate($currentUser, $workout, $block, $input, $movement, $this->clock->today());
        if (null === $movement) {
            // Unreachable: the validator refuses a movement that is not offered.
            throw new DataModelNotFoundException(WorkoutExerciseDataModel::class);
        }

        $exercise = new WorkoutExerciseDataModel();
        $exercise->block = $block;
        $exercise->movement = $movement;
        $exercise->position = $this->nextPositionEvaluator->evaluate($block->exercises);
        $exercise->restInSeconds = $input->restInSeconds;
        $this->workoutExercisePersisterGateway->create($exercise);

        return $this->outputFactory->buildOne($workout);
    }
}
