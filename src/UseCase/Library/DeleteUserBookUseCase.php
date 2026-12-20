<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Gateway\Persister\Library\UserBookPersisterGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Validation\Validator\Library\DeleteUserBookValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/**
 * Taking a book out of one's library: its readings, its rating and its review go with it, and what
 * the readings earned is taken back — the database deletes their gains with them. Its rating
 * leaves the book's community rating (RefreshBookRatingEventHandler).
 */
final readonly class DeleteUserBookUseCase implements UseCaseInterface
{
    public function __construct(
        private DeleteUserBookValidator $validator,
        private UserBookProviderGateway $userBookProviderGateway,
        private UserBookPersisterGateway $userBookPersisterGateway,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $userBookId): void
    {
        $userBook = $this->userBookProviderGateway->findOneById($userBookId);
        if (null === $userBook) {
            throw new DataModelNotFoundException(UserBookDataModel::class);
        }

        $this->validator->validate($currentUser, $userBook);

        $this->userBookPersisterGateway->delete($userBook);
    }
}
