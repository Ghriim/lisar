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
use App\Domain\Gateway\Provider\Library\EditionProviderGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Validator\Library\UpdateUserBookValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use LogicException;

/**
 * What the person says of a book of their library: the edition owned, the rating, the review. None
 * of them moves what was earned: a reading ended keeps the edition it was read in; the open one
 * follows the edition owned. The rating moves the book's community rating
 * (RefreshBookRatingEventHandler).
 */
final readonly class UpdateUserBookUseCase implements UseCaseInterface
{
    public function __construct(
        private UpdateUserBookValidator $validator,
        private UserBookProviderGateway $userBookProviderGateway,
        private EditionProviderGateway $editionProviderGateway,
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
        $edition = null !== $input->editionId && $input->editionId > 0 ? $this->editionProviderGateway->findOneById($input->editionId) : null;

        $this->validator->validate($currentUser, $userBook, $input, $edition);

        $userBook->edition = $edition ?? throw new LogicException('The validator lets no library book through without its edition.');
        // The open reading follows the edition owned; across formats its position does not carry over.
        foreach ($userBook->readings as $reading) {
            if (true === in_array($reading->status, ReadingStatusRegistry::OPEN, true) && $reading->edition !== $edition) {
                $reading->currentPosition = $reading->edition->format === $edition->format ? $reading->currentPosition : null;
                $reading->edition = $edition;
            }
        }
        $userBook->rating = $input->rating;
        // A blank review is no review.
        $userBook->review = null !== $input->review && '' !== trim($input->review) ? $input->review : null;
        $this->userBookPersisterGateway->update($userBook);

        return $this->outputFactory->buildOne($userBook);
    }
}
