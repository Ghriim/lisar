<?php

declare(strict_types=1);

namespace App\Infrastructure\Controller\Library;

use App\Domain\DTO\Input\Library\CreateShelfDataInput;
use App\Domain\DTO\Input\Library\UpdateShelfDataInput;
use App\Domain\DTO\Output\Library\ShelfDataOutput;
use App\Infrastructure\Controller\AbstractBaseController;
use App\Infrastructure\HttpKernel\Attribute\MapDataInput;
use App\UseCase\Library\CreateShelfUseCase;
use App\UseCase\Library\DeleteShelfUseCase;
use App\UseCase\Library\ListShelvesUseCase;
use App\UseCase\Library\UpdateShelfUseCase;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The shelves of the account's own, to sort its library by. A book is put on them from
 * `PUT /api/me/books/{id}/shelves`; someone else's shelf is refused.
 */
#[OA\Tag(name: 'Library')]
final class ShelfController extends AbstractBaseController
{
    #[Route('/api/me/shelves', methods: Request::METHOD_GET)]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The account\'s shelves, by name, the empty ones too.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: ShelfDataOutput::class))),
    )]
    public function listShelves(ListShelvesUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser()));
    }

    #[Route('/api/me/shelves', methods: Request::METHOD_POST)]
    #[OA\RequestBody(required: true, content: new Model(type: CreateShelfDataInput::class))]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'A shelf of the account\'s own, empty.', content: new OA\JsonContent(ref: new Model(type: ShelfDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A blank or too long name, or one of the account\'s shelves\' already.')]
    public function createShelf(
        #[MapDataInput] CreateShelfDataInput $input,
        CreateShelfUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input), Response::HTTP_CREATED);
    }

    #[Route('/api/me/shelves/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateShelfDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The shelf, renamed: its books stay on it.', content: new OA\JsonContent(ref: new Model(type: ShelfDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such shelf.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Another account\'s shelf, a blank or too long name, or another shelf\'s.')]
    public function updateShelf(
        int $id,
        #[MapDataInput] UpdateShelfDataInput $input,
        UpdateShelfUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/shelves/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_DELETE)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Deleted: its books came off it, and stay in the library.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such shelf.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Another account\'s shelf.')]
    public function deleteShelf(int $id, DeleteShelfUseCase $useCase): JsonResponse
    {
        $useCase->execute($this->getCurrentUser(), $id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
