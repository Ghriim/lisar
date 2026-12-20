<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateReadingEditionDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Gateway\Provider\Library\EditionProviderGateway;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Validation\Validator\Library\UpdateReadingEditionValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;
use LogicException;

/**
 * Changing the edition an open reading is read in — « Envie », « À lire » or « En cours ». Its
 * position stays from one edition to another of the same format, the same page or the same time
 * heard; across formats it is unsaid again, minutes not being pages. An ended reading keeps the
 * edition it was read in, so nothing earned moves.
 */
final readonly class UpdateReadingEditionUseCase implements UseCaseInterface
{
    public function __construct(
        private UpdateReadingEditionValidator $validator,
        private ReadingProviderGateway $readingProviderGateway,
        private EditionProviderGateway $editionProviderGateway,
        private ReadingPersisterGateway $readingPersisterGateway,
        private UserBookOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $readingId, UpdateReadingEditionDataInput $input): UserBookDataOutput
    {
        $reading = $this->readingProviderGateway->findOneById($readingId);
        if (null === $reading) {
            throw new DataModelNotFoundException(ReadingDataModel::class);
        }
        $edition = null !== $input->editionId && $input->editionId > 0 ? $this->editionProviderGateway->findOneById($input->editionId) : null;

        $this->validator->validate($currentUser, $reading, $input, $edition);

        $edition ??= throw new LogicException('The validator lets no reading through without its edition.');
        $reading->currentPosition = $reading->edition->format === $edition->format ? $reading->currentPosition : null;
        $reading->edition = $edition;
        $this->readingPersisterGateway->update($reading);

        return $this->outputFactory->buildOne($reading->userBook);
    }
}
