<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Validation\Validator\Library\DeleteReadingValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/**
 * Deleting a reading, whatever its status, but not a book's last: that one goes with the book. It
 * takes back what it earned — the database deletes its gains with it — since a reading can be
 * reopened at any time: kept, deleting then reading the book again would earn it twice.
 */
final readonly class DeleteReadingUseCase implements UseCaseInterface
{
    public function __construct(
        private DeleteReadingValidator $validator,
        private ReadingProviderGateway $readingProviderGateway,
        private ReadingPersisterGateway $readingPersisterGateway,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $readingId): void
    {
        $reading = $this->readingProviderGateway->findOneById($readingId);
        if (null === $reading) {
            throw new DataModelNotFoundException(ReadingDataModel::class);
        }

        $this->validator->validate($currentUser, $reading);

        $this->readingPersisterGateway->delete($reading);
    }
}
