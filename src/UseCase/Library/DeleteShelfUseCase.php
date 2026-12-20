<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Gateway\Persister\Library\ShelfPersisterGateway;
use App\Domain\Gateway\Provider\Library\ShelfProviderGateway;
use App\Domain\Validation\Validator\Library\DeleteShelfValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/** Deleting one of the person's shelves: its books come off it, and stay in the library. */
final readonly class DeleteShelfUseCase implements UseCaseInterface
{
    public function __construct(
        private DeleteShelfValidator $validator,
        private ShelfProviderGateway $shelfProviderGateway,
        private ShelfPersisterGateway $shelfPersisterGateway,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $shelfId): void
    {
        $shelf = $this->shelfProviderGateway->findOneById($shelfId);
        if (null === $shelf) {
            throw new DataModelNotFoundException(ShelfDataModel::class);
        }

        $this->validator->validate($currentUser, $shelf);

        $this->shelfPersisterGateway->delete($shelf);
    }
}
