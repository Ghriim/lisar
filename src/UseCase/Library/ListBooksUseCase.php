<?php

declare(strict_types=1);

namespace App\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\ListBooksDataInput;
use App\Domain\DTO\Output\Library\BookDataOutput;
use App\Domain\DTO\Output\PaginatedListDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\Library\BookOutputFactory;
use App\Domain\Gateway\Provider\Library\BookProviderGateway;
use App\Domain\Validation\Validator\Library\ListBooksValidator;
use App\UseCase\UseCaseInterface;

/**
 * Searching the common book catalogue, by title or author, to add a book to one's library.
 * Paginated: the catalogue will grow with the third-party book API.
 */
final readonly class ListBooksUseCase implements UseCaseInterface
{
    public function __construct(
        private ListBooksValidator $validator,
        private BookProviderGateway $bookProviderGateway,
        private BookOutputFactory $outputFactory,
    ) {
    }

    /**
     * @return PaginatedListDataOutput<BookDataOutput>
     *
     * @throws ValidationException
     */
    public function execute(UserDataModel $currentUser, ListBooksDataInput $input): PaginatedListDataOutput
    {
        $this->validator->validate($currentUser, $input);

        $books = $this->bookProviderGateway->findAllForSearch(
            $input->search,
            $input->perPage,
            ($input->page - 1) * $input->perPage,
        );

        return $this->outputFactory->buildPaginated(
            $books,
            $this->bookProviderGateway->countAllForSearch($input->search),
            $input->page,
            $input->perPage,
        );
    }
}
