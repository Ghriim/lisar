<?php

declare(strict_types=1);

namespace App\UseCase\Training;

use App\Domain\DTO\DataModel\Training\WorkoutBlockDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Training\ReorderWorkoutBlocksDataInput;
use App\Domain\DTO\Output\Training\WorkoutDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Training\WorkoutOutputFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Persister\Training\WorkoutBlockPersisterGateway;
use App\Domain\Gateway\Provider\Training\WorkoutProviderGateway;
use App\Domain\Validation\Validator\Training\ReorderWorkoutBlocksValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use Doctrine\Common\Collections\Collection;

/**
 * Putting a workout's blocks in a new order. The list names every block, each once.
 */
final readonly class ReorderWorkoutBlocksUseCase implements UseCaseInterface
{
    public function __construct(
        private DayClockContractGateway $clock,
        private ReorderWorkoutBlocksValidator $validator,
        private WorkoutProviderGateway $workoutProviderGateway,
        private WorkoutBlockPersisterGateway $workoutBlockPersisterGateway,
        private WorkoutOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $workoutId, ReorderWorkoutBlocksDataInput $input): WorkoutDataOutput
    {
        $workout = $this->workoutProviderGateway->findOneById($workoutId);
        if (null === $workout) {
            throw new DataModelNotFoundException(WorkoutDataModel::class);
        }

        $this->validator->validate($currentUser, $input, $workout, $this->clock->today());

        // The validator saw to it that the list names every block of the workout, each once.
        $positions = array_flip($input->blockIds);
        foreach ($workout->blocks as $block) {
            $position = $positions[$block->id] ?? $block->position;
            if ($position !== $block->position) {
                $block->position = $position;
                $this->workoutBlockPersisterGateway->update($block);
            }
        }

        // The collection was loaded in the old order, and Doctrine never sorts a loaded one again:
        // put it in the order just written, which the answer is built from.
        $this->putInOrder($workout->blocks, $input->blockIds);

        return $this->outputFactory->buildOne($workout);
    }

    /**
     * @param Collection<int, WorkoutBlockDataModel> $blocks
     * @param list<int>                              $blockIds every block of the collection, each once, in the new order
     */
    private function putInOrder(Collection $blocks, array $blockIds): void
    {
        $byId = [];
        foreach ($blocks as $block) {
            $byId[(int) $block->id] = $block;
        }

        $blocks->clear();
        foreach ($blockIds as $blockId) {
            $blocks->add($byId[$blockId]);
        }
    }
}
