<?php

declare(strict_types=1);

namespace App\Infrastructure\Controller\Library;

use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\DTO\Input\Library\CreateUserBookDataInput;
use App\Domain\DTO\Input\Library\UpdateUserBookDataInput;
use App\Domain\DTO\Input\Library\UpdateUserBookShelvesDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Infrastructure\Controller\AbstractBaseController;
use App\Infrastructure\HttpKernel\Attribute\MapDataInput;
use App\UseCase\Library\CreateReadingUseCase;
use App\UseCase\Library\CreateUserBookUseCase;
use App\UseCase\Library\DeleteUserBookUseCase;
use App\UseCase\Library\ListUserBooksUseCase;
use App\UseCase\Library\UpdateUserBookShelvesUseCase;
use App\UseCase\Library\UpdateUserBookUseCase;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The account's library: the books of the catalogue it has added, each once, with the edition it
 * owns, its rating, its review and its readings. Someone else's library book is refused.
 */
#[OA\Tag(name: 'Library')]
final class UserBookController extends AbstractBaseController
{
    #[Route('/api/me/books', methods: Request::METHOD_GET)]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Every book of the library, with its readings, the latest first: by their latest reading, the latest ended, started or added first. Not paginated.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: UserBookDataOutput::class))),
    )]
    public function listUserBooks(ListUserBooksUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser()));
    }

    #[Route('/api/me/books', methods: Request::METHOD_POST)]
    #[OA\RequestBody(required: true, content: new Model(type: CreateUserBookDataInput::class))]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'The book is in the library, its first reading « Envie », « À lire » or « En cours ».', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid payload, unknown book, an edition not of it, or the book already in the library.')]
    public function createUserBook(
        #[MapDataInput] CreateUserBookDataInput $input,
        CreateUserBookUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input), Response::HTTP_CREATED);
    }

    #[Route('/api/me/books/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateUserBookDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The library book, with its edition, rating and review as sent, and the book\'s community rating with it: what was earned does not move.', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such library book.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid payload, an edition not of the book, or one shorter than the page of its reading « En cours ».')]
    public function updateUserBook(
        int $id,
        #[MapDataInput] UpdateUserBookDataInput $input,
        UpdateUserBookUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/books/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_DELETE)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Out of the library, with its readings — what they earned taken back — and off its shelves.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such library book.')]
    public function deleteUserBook(int $id, DeleteUserBookUseCase $useCase): JsonResponse
    {
        $useCase->execute($this->getCurrentUser(), $id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/me/books/{id}/shelves', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateUserBookShelvesDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The library book, on the shelves sent and off the others.', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such library book.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Another account\'s library book, or a shelf unknown or not of this account.')]
    public function updateUserBookShelves(
        int $id,
        #[MapDataInput] UpdateUserBookShelvesDataInput $input,
        UpdateUserBookShelvesUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/books/{id}/readings', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: CreateReadingDataInput::class))]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'The library book, read again: a new reading « À lire » or « En cours », the latest.', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such library book.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid payload, or a reading of the book still open.')]
    public function createReading(
        int $id,
        #[MapDataInput] CreateReadingDataInput $input,
        CreateReadingUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input), Response::HTTP_CREATED);
    }
}
