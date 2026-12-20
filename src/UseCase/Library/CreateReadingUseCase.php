<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\DataModelFactory\Library\ReadingDataModelFactory;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Validator\Library\CreateReadingValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use DateTimeImmutable;
use LogicException;
use Psr\Clock\ClockInterface;

/**
 * Reading a book of one's library again, once its latest reading has ended: a new reading
 * « En cours », started that instant, in the edition of the latest — changed afterwards on the
 * reading itself —, which earns again. The earlier ones stay as they were.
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
    public function execute(UserDataModel $currentUser, int $userBookId): UserBookDataOutput
    {
        $userBook = $this->userBookProviderGateway->findOneById($userBookId);
        if (null === $userBook) {
            throw new DataModelNotFoundException(UserBookDataModel::class);
        }

        $this->validator->validate($currentUser, $userBook);

        // The latest reading, whatever order they were loaded in.
        $latest = null;
        foreach ($userBook->readings as $one) {
            if (null === $latest || $one->id > $latest->id) {
                $latest = $one;
            }
        }
        $reading = $this->readingDataModelFactory->build(
            $userBook,
            ($latest ?? throw new LogicException('A library book always has a reading.'))->edition,
            ReadingStatusRegistry::READING,
            DateTimeImmutable::createFromInterface($this->clock->now()),
        );
        $this->readingPersisterGateway->create($reading);

        return $this->outputFactory->buildOne($userBook);
    }
}
