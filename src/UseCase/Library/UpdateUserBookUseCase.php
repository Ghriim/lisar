<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateUserBookDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\UserBookPersisterGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Validation\Validator\Library\UpdateUserBookValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/**
 * What the person says of a book of their library: the rating, the review. Neither earns anything.
 * The rating moves the book's community rating (RefreshBookRatingEventHandler). The edition is the
 * readings' own (UpdateReadingEditionUseCase).
 */
final readonly class UpdateUserBookUseCase implements UseCaseInterface
{
    public function __construct(
        private UpdateUserBookValidator $validator,
        private UserBookProviderGateway $userBookProviderGateway,
        private UserBookPersisterGateway $userBookPersisterGateway,
        private UserBookOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $userBookId, UpdateUserBookDataInput $input): UserBookDataOutput
    {
        $userBook = $this->userBookProviderGateway->findOneById($userBookId);
        if (null === $userBook) {
            throw new DataModelNotFoundException(UserBookDataModel::class);
        }
        $this->validator->validate($currentUser, $userBook, $input);

        $userBook->rating = $input->rating;
        // A blank review is no review.
        $userBook->review = null !== $input->review && '' !== trim($input->review) ? $input->review : null;
        $this->userBookPersisterGateway->update($userBook);

        return $this->outputFactory->buildOne($userBook);
    }
}
