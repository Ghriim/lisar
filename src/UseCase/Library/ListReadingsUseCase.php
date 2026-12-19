<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Library\ReadingDataOutput;
use App\Domain\Factory\OutputFactory\Library\ReadingOutputFactory;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Validation\Validator\Library\ListReadingsValidator;
use App\UseCase\UseCaseInterface;

/**
 * The person's whole library in one call — its four tabs are drawn from it, so switching tabs
 * asks the server nothing. Not paginated: one person's library stays in the hundreds at most.
 */
final readonly class ListReadingsUseCase implements UseCaseInterface
{
    public function __construct(
        private ListReadingsValidator $validator,
        private ReadingProviderGateway $readingProviderGateway,
        private ReadingOutputFactory $outputFactory,
    ) {
    }

    /** @return list<ReadingDataOutput> */
    public function execute(UserDataModel $currentUser): array
    {
        $this->validator->validate($currentUser);

        return $this->outputFactory->buildMany($this->readingProviderGateway->findAllForOwner($currentUser));
    }
}
