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
use App\Domain\Validation\Validator\Library\ReopenReadingValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Reopening a reading « Lu » or « Abandonné », at any time: « En cours » again, in the edition owned,
 * back where it stopped if that edition is the one it was read in, and what it earned goes back. One still open is left as it is.
 */
final readonly class ReopenReadingUseCase implements UseCaseInterface
{
    public function __construct(
        private ReopenReadingValidator $validator,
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

        if (true === in_array($reading->status, ReadingStatusRegistry::ENDED, true)) {
            // Back in the edition owned now: where it stopped, if that edition is the same one.
            $reading->currentPosition = $reading->edition === $reading->userBook->edition ? $reading->stoppedAtPosition ?? $reading->currentPosition : null;
            $reading->edition = $reading->userBook->edition;
            $reading->status = ReadingStatusRegistry::READING;
            $reading->stoppedAtPosition = null;
            $reading->endedAt = null;
            $reading->startedAt ??= DateTimeImmutable::createFromInterface($this->clock->now());
            $this->readingPersisterGateway->update($reading);
        }

        return $this->outputFactory->buildOne($reading->userBook);
    }
}
