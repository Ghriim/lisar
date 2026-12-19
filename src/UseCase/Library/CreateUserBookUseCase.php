<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateUserBookDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\DataModelFactory\Library\ReadingDataModelFactory;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\UserBookPersisterGateway;
use App\Domain\Gateway\Provider\Library\BookProviderGateway;
use App\Domain\Gateway\Provider\Library\EditionProviderGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Validation\Validator\Library\CreateUserBookValidator;
use App\UseCase\UseCaseInterface;
use DateTimeImmutable;
use LogicException;
use Psr\Clock\ClockInterface;

/**
 * Adding a book of the catalogue to one's library, in the edition owned, with its first reading
 * « À lire » or « En cours ». A book already in it is refused: it is read again from its window.
 */
final readonly class CreateUserBookUseCase implements UseCaseInterface
{
    public function __construct(
        private CreateUserBookValidator $validator,
        private BookProviderGateway $bookProviderGateway,
        private EditionProviderGateway $editionProviderGateway,
        private UserBookProviderGateway $userBookProviderGateway,
        private UserBookPersisterGateway $userBookPersisterGateway,
        private ReadingDataModelFactory $readingDataModelFactory,
        private UserBookOutputFactory $outputFactory,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, CreateUserBookDataInput $input): UserBookDataOutput
    {
        $book = null !== $input->bookId && $input->bookId > 0 ? $this->bookProviderGateway->findOneById($input->bookId) : null;
        $edition = null !== $input->editionId && $input->editionId > 0 ? $this->editionProviderGateway->findOneById($input->editionId) : null;
        $userBook = null !== $book ? $this->userBookProviderGateway->findOneForOwnerAndBook($currentUser, $book) : null;

        $this->validator->validate($currentUser, $input, $book, $edition, $userBook);

        $userBook = $this->readingDataModelFactory->buildUserBook(
            $currentUser,
            $book ?? throw new LogicException('The validator lets no library book through without its book.'),
            $edition ?? throw new LogicException('The validator lets no library book through without its edition.'),
            $input->status ?? throw new LogicException('The validator lets no library book through without its status.'),
            DateTimeImmutable::createFromInterface($this->clock->now()),
        );
        $this->userBookPersisterGateway->create($userBook);

        return $this->outputFactory->buildOne($userBook);
    }
}
