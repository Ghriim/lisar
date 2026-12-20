<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Validator\Library\StartReadingValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Starting a reading « Envie » or « À lire »: « En cours » from that instant — a book wanted is
 * had, then. One already started is left as it is.
 */
final readonly class StartReadingUseCase implements UseCaseInterface
{
    public function __construct(
        private StartReadingValidator $validator,
        private ReadingProviderGateway $readingProviderGateway,
        private ReadingPersisterGateway $readingPersisterGateway,
        private UserBookOutputFactory $outputFactory,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $readingId): UserBookDataOutput
    {
        $reading = $this->readingProviderGateway->findOneById($readingId);
        if (null === $reading) {
            throw new DataModelNotFoundException(ReadingDataModel::class);
        }

        $this->validator->validate($currentUser, $reading);

        if (ReadingStatusRegistry::READING !== $reading->status) {
            $reading->status = ReadingStatusRegistry::READING;
            $reading->startedAt = DateTimeImmutable::createFromInterface($this->clock->now());
            $this->readingPersisterGateway->update($reading);
        }

        return $this->outputFactory->buildOne($reading->userBook);
    }
}
