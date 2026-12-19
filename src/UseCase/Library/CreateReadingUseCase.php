<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\DataModelFactory\Library\ReadingDataModelFactory;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Validation\Validator\Library\CreateReadingValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use DateTimeImmutable;
use LogicException;
use Psr\Clock\ClockInterface;

/**
 * Reading a book of one's library again, once its latest reading has ended: a new reading,
 * « À lire » or « En cours », which earns again. The earlier ones stay as they were.
 */
final readonly class CreateReadingUseCase implements UseCaseInterface
{
    public function __construct(
        private CreateReadingValidator $validator,
        private UserBookProviderGateway $userBookProviderGateway,
        private ReadingPersisterGateway $readingPersisterGateway,
        private ReadingDataModelFactory $readingDataModelFactory,
        private UserBookOutputFactory $outputFactory,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $userBookId, CreateReadingDataInput $input): UserBookDataOutput
    {
        $userBook = $this->userBookProviderGateway->findOneById($userBookId);
        if (null === $userBook) {
            throw new DataModelNotFoundException(UserBookDataModel::class);
        }

        $this->validator->validate($currentUser, $userBook, $input);

        $reading = $this->readingDataModelFactory->build(
            $userBook,
            $input->status ?? throw new LogicException('The validator lets no reading through without its status.'),
            DateTimeImmutable::createFromInterface($this->clock->now()),
        );
        $this->readingPersisterGateway->create($reading);

        return $this->outputFactory->buildOne($userBook);
    }
}
