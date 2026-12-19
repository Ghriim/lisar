<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\UpdateReadingPageDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Validation\Validator\Library\UpdateReadingPageValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

/**
 * Moving the page a reading « En cours » is at. It earns nothing: a reading earns when it ends.
 */
final readonly class UpdateReadingPageUseCase implements UseCaseInterface
{
    public function __construct(
        private UpdateReadingPageValidator $validator,
        private ReadingProviderGateway $readingProviderGateway,
        private ReadingPersisterGateway $readingPersisterGateway,
        private UserBookOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws DataModelNotFoundException
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, int $readingId, UpdateReadingPageDataInput $input): UserBookDataOutput
    {
        $reading = $this->readingProviderGateway->findOneById($readingId);
        if (null === $reading) {
            throw new DataModelNotFoundException(ReadingDataModel::class);
        }

        $this->validator->validate($currentUser, $reading, $input);

        $reading->currentPage = $input->currentPage;
        $this->readingPersisterGateway->update($reading);

        return $this->outputFactory->buildOne($reading->userBook);
    }
}
