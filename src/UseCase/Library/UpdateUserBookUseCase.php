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
use App\Domain\Validation\Validator\Library\UpdateUserBookValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use LogicException;

/**
 * What the person says of a book of their library: the edition owned, the rating, the review. None
 * of them moves what was earned: a reading ended earned by the edition it was read in.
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
        $userBook->rating = $input->rating;
        // A blank review is no review.
        $userBook->review = null !== $input->review && '' !== trim($input->review) ? $input->review : null;
        $this->userBookPersisterGateway->update($userBook);

        return $this->outputFactory->buildOne($userBook);
    }
}
