<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateShelfDataInput;
use App\Domain\DTO\Output\Library\ShelfDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Library\ShelfOutputFactory;
use App\Domain\Gateway\Persister\Library\ShelfPersisterGateway;
use App\Domain\Gateway\Provider\Library\ShelfProviderGateway;
use App\Domain\Validation\Validator\Library\UpdateShelfValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/** Renaming one of the person's shelves: its books stay on it. */
final readonly class UpdateShelfUseCase implements UseCaseInterface
{
    public function __construct(
        private UpdateShelfValidator $validator,
        private ShelfProviderGateway $shelfProviderGateway,
        private ShelfPersisterGateway $shelfPersisterGateway,
        private ShelfOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $shelfId, UpdateShelfDataInput $input): ShelfDataOutput
    {
        $shelf = $this->shelfProviderGateway->findOneById($shelfId);
        if (null === $shelf) {
            throw new DataModelNotFoundException(ShelfDataModel::class);
        }
        $name = trim($input->name);

        $this->validator->validate($currentUser, $shelf, $input, $this->shelfProviderGateway->findOneForOwnerByName($currentUser, $name));

        $shelf->name = $name;
        $this->shelfPersisterGateway->update($shelf);

        return $this->outputFactory->buildOne($shelf);
    }
}
