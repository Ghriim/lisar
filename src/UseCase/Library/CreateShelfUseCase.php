<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateShelfDataInput;
use App\Domain\DTO\Output\Library\ShelfDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\DataModelFactory\Library\ShelfDataModelFactory;
use App\Domain\Factory\OutputFactory\Library\ShelfOutputFactory;
use App\Domain\Gateway\Persister\Library\ShelfPersisterGateway;
use App\Domain\Gateway\Provider\Library\ShelfProviderGateway;
use App\Domain\Validation\Validator\Library\CreateShelfValidator;
use App\UseCase\UseCaseInterface;

/** A shelf of the person's own, empty, under a name none of their shelves has. */
final readonly class CreateShelfUseCase implements UseCaseInterface
{
    public function __construct(
        private CreateShelfValidator $validator,
        private ShelfProviderGateway $shelfProviderGateway,
        private ShelfPersisterGateway $shelfPersisterGateway,
        private ShelfDataModelFactory $shelfDataModelFactory,
        private ShelfOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, CreateShelfDataInput $input): ShelfDataOutput
    {
        $name = trim($input->name);

        $this->validator->validate($currentUser, $input, $this->shelfProviderGateway->findOneForOwnerByName($currentUser, $name));

        $shelf = $this->shelfDataModelFactory->build($currentUser, $name);
        $this->shelfPersisterGateway->create($shelf);

        return $this->outputFactory->buildOne($shelf);
    }
}
