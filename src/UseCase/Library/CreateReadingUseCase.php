<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\DTO\Output\Library\ReadingDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\DataModelFactory\Library\ReadingDataModelFactory;
use App\Domain\Factory\OutputFactory\Library\ReadingOutputFactory;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Gateway\Provider\Library\BookProviderGateway;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Validation\Validator\Library\CreateReadingValidator;
use App\UseCase\UseCaseInterface;
use DateTimeImmutable;
use LogicException;
use Psr\Clock\ClockInterface;

/**
 * Adding a book of the catalogue to one's library, « À lire » or « En cours ». A book already
 * open in it is refused; one read or abandoned before is read again, as a new reading.
 */
final readonly class CreateReadingUseCase implements UseCaseInterface
{
    public function __construct(
        private CreateReadingValidator $validator,
        private BookProviderGateway $bookProviderGateway,
        private ReadingProviderGateway $readingProviderGateway,
        private ReadingPersisterGateway $readingPersisterGateway,
        private ReadingDataModelFactory $readingDataModelFactory,
        private ReadingOutputFactory $outputFactory,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, CreateReadingDataInput $input): ReadingDataOutput
    {
        $book = null !== $input->bookId && $input->bookId > 0 ? $this->bookProviderGateway->findOneById($input->bookId) : null;
        $openReading = null !== $book ? $this->readingProviderGateway->findOneOpenForOwnerAndBook($currentUser, $book) : null;

        $this->validator->validate($currentUser, $input, $book, $openReading);

        $reading = $this->readingDataModelFactory->build(
            $currentUser,
            $book ?? throw new LogicException('The validator lets no reading through without its book.'),
            $input->status ?? throw new LogicException('The validator lets no reading through without its status.'),
            DateTimeImmutable::createFromInterface($this->clock->now()),
        );
        $this->readingPersisterGateway->create($reading);

        return $this->outputFactory->buildOne($reading);
    }
}
