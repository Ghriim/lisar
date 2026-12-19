<?php

declare(strict_types=1);

namespace App\Infrastructure\Controller\Library;

use App\Domain\DTO\Input\Library\ListBooksDataInput;
use App\Domain\DTO\Output\Library\BookDataOutput;
use App\Infrastructure\Controller\AbstractBaseController;
use App\Infrastructure\HttpKernel\Attribute\MapDataInput;
use App\UseCase\Library\ListBooksUseCase;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The common book catalogue, which any signed-in person searches to add a book to their library.
 */
#[OA\Tag(name: 'Library')]
final class BookController extends AbstractBaseController
{
    #[Route('/api/library/books', methods: Request::METHOD_GET)]
    #[OA\Parameter(name: 'search', in: 'query', description: 'Matched against the title and the author.', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1))]
    #[OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer', default: 25, maximum: 100))]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The matching books, by title, in the paginated envelope.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: new Model(type: BookDataOutput::class))),
                new OA\Property(property: 'total', type: 'integer'),
                new OA\Property(property: 'page', type: 'integer'),
                new OA\Property(property: 'perPage', type: 'integer'),
            ],
        ),
    )]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid search or pagination.')]
    public function listBooks(
        #[MapDataInput] ListBooksDataInput $input,
        ListBooksUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input));
    }
}
