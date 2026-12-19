<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Validation\Validator\Library\ListUserBooksValidator;
use App\UseCase\UseCaseInterface;

/**
 * The person's whole library in one call, each book with all its readings — its four tabs are drawn from it, so switching tabs
 * asks the server nothing. Not paginated: one person's library stays in the hundreds at most.
 */
final readonly class ListUserBooksUseCase implements UseCaseInterface
{
    public function __construct(
        private ListUserBooksValidator $validator,
        private UserBookProviderGateway $userBookProviderGateway,
        private UserBookOutputFactory $outputFactory,
    ) {
    }

    /** @return list<UserBookDataOutput> */
    public function execute(UserDataModel $currentUser): array
    {
        $this->validator->validate($currentUser);

        return $this->outputFactory->buildMany($this->userBookProviderGateway->findAllForOwner($currentUser));
    }
}
