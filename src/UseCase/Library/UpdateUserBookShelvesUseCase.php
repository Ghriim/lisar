<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateUserBookShelvesDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\UserBookPersisterGateway;
use App\Domain\Gateway\Provider\Library\ShelfProviderGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Validation\Validator\Library\UpdateUserBookShelvesValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/**
 * Putting a book of the library on the person's shelves, as a whole: on those asked for, off the
 * others. It moves nothing earned, and no rating.
 */
final readonly class UpdateUserBookShelvesUseCase implements UseCaseInterface
{
    public function __construct(
        private UpdateUserBookShelvesValidator $validator,
        private UserBookProviderGateway $userBookProviderGateway,
        private ShelfProviderGateway $shelfProviderGateway,
        private UserBookPersisterGateway $userBookPersisterGateway,
        private UserBookOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $userBookId, UpdateUserBookShelvesDataInput $input): UserBookDataOutput
    {
        $userBook = $this->userBookProviderGateway->findOneById($userBookId);
        if (null === $userBook) {
            throw new DataModelNotFoundException(UserBookDataModel::class);
        }
        // Only ints reach the query: any other shape is the validator's to refuse.
        $shelfIds = array_values(array_filter($input->shelfIds, is_int(...)));
        $shelves = $this->shelfProviderGateway->findAllForOwnerByIds($currentUser, $shelfIds);

        $this->validator->validate($currentUser, $userBook, $input, $shelves);

        $userBook->shelves->clear();
        foreach ($shelves as $shelf) {
            $userBook->shelves->add($shelf);
        }
        $this->userBookPersisterGateway->update($userBook);

        return $this->outputFactory->buildOne($userBook);
    }
}
