<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\AbandonReadingDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Validator\Library\AbandonReadingValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Giving a reading up at a page, « À lire » or « En cours »: « Abandonné » from that instant. It
 * earns then, the pages up to that one, to Intelligence. On a reading « Abandonné » already, it
 * corrects the stopping page — reopening and giving up again in one step — and earns again by it.
 */
final readonly class AbandonReadingUseCase implements UseCaseInterface
{
    public function __construct(
        private AbandonReadingValidator $validator,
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
    public function execute(UserDataModel $currentUser, int $readingId, AbandonReadingDataInput $input): UserBookDataOutput
    {
        $reading = $this->readingProviderGateway->findOneById($readingId);
        if (null === $reading) {
            throw new DataModelNotFoundException(ReadingDataModel::class);
        }

        $this->validator->validate($currentUser, $reading, $input);

        if (ReadingStatusRegistry::ABANDONED !== $reading->status || $input->stoppedAtPosition !== $reading->stoppedAtPosition) {
            $reading->status = ReadingStatusRegistry::ABANDONED;
            $reading->stoppedAtPosition = $input->stoppedAtPosition;
            $reading->currentPosition = $input->stoppedAtPosition;
            $reading->endedAt = DateTimeImmutable::createFromInterface($this->clock->now());
            $this->readingPersisterGateway->update($reading);
        }

        return $this->outputFactory->buildOne($reading->userBook);
    }
}
