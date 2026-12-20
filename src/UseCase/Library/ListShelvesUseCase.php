<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Library\ShelfDataOutput;
use App\Domain\Factory\OutputFactory\Library\ShelfOutputFactory;
use App\Domain\Gateway\Provider\Library\ShelfProviderGateway;
use App\Domain\Validation\Validator\Library\ListShelvesValidator;
use App\UseCase\UseCaseInterface;

/** The person's shelves, by name — the empty ones too, which the library's books alone would not show. */
final readonly class ListShelvesUseCase implements UseCaseInterface
{
    public function __construct(
        private ListShelvesValidator $validator,
        private ShelfProviderGateway $shelfProviderGateway,
        private ShelfOutputFactory $outputFactory,
    ) {
    }

    /** @return list<ShelfDataOutput> */
    public function execute(UserDataModel $currentUser): array
    {
        $this->validator->validate($currentUser);

        return $this->outputFactory->buildMany($this->shelfProviderGateway->findAllForOwner($currentUser));
    }
}
