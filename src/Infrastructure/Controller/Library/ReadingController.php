<?php

declare(strict_types=1);

namespace App\Infrastructure\Controller\Library;

use App\Domain\DTO\Input\Library\AbandonReadingDataInput;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\DTO\Input\Library\UpdateReadingPageDataInput;
use App\Domain\DTO\Output\Library\ReadingDataOutput;
use App\Infrastructure\Controller\AbstractBaseController;
use App\Infrastructure\HttpKernel\Attribute\MapDataInput;
use App\UseCase\Library\AbandonReadingUseCase;
use App\UseCase\Library\CreateReadingUseCase;
use App\UseCase\Library\DeleteReadingUseCase;
use App\UseCase\Library\FinishReadingUseCase;
use App\UseCase\Library\ListReadingsUseCase;
use App\UseCase\Library\ReopenReadingUseCase;
use App\UseCase\Library\StartReadingUseCase;
use App\UseCase\Library\UpdateReadingPageUseCase;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The library: the books the account reads, has read, has given up on or means to read. Every
 * route works on the readings of the account the access token belongs to: someone else's reading
 * is answered as not found.
 */
#[OA\Tag(name: 'Library')]
final class ReadingController extends AbstractBaseController
{
    #[Route('/api/me/readings', methods: Request::METHOD_GET)]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Every reading of the account, with its book: the latest ended, started or added first. Not paginated.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: ReadingDataOutput::class))),
    )]
    public function listReadings(ListReadingsUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser()));
    }

    #[Route('/api/me/readings', methods: Request::METHOD_POST)]
    #[OA\RequestBody(required: true, content: new Model(type: CreateReadingDataInput::class))]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'The book is in the library, « À lire » or « En cours ».', content: new OA\JsonContent(ref: new Model(type: ReadingDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid payload, unknown book, or a reading of it still open.')]
    public function createReading(
        #[MapDataInput] CreateReadingDataInput $input,
        CreateReadingUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input), Response::HTTP_CREATED);
    }

    #[Route('/api/me/readings/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_DELETE)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Deleted, and what it earned taken back.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    public function deleteReading(int $id, DeleteReadingUseCase $useCase): JsonResponse
    {
        $useCase->execute($this->getCurrentUser(), $id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/me/readings/{id}/page', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateReadingPageDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, at its new page.', content: new OA\JsonContent(ref: new Model(type: ReadingDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Not « En cours », or a page beyond the book.')]
    public function updateReadingPage(
        int $id,
        #[MapDataInput] UpdateReadingPageDataInput $input,
        UpdateReadingPageUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/readings/{id}/start', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, « En cours ».', content: new OA\JsonContent(ref: new Model(type: ReadingDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Ended: reopened, not started.')]
    public function startReading(int $id, StartReadingUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/readings/{id}/finish', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, « Lu »: it earned.', content: new OA\JsonContent(ref: new Model(type: ReadingDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: '« Abandonné »: reopened first.')]
    public function finishReading(int $id, FinishReadingUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/readings/{id}/abandon', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: AbandonReadingDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, « Abandonné » at that page: it earned.', content: new OA\JsonContent(ref: new Model(type: ReadingDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: '« Lu »: reopened first; or a stopping page not before the book\'s last.')]
    public function abandonReading(
        int $id,
        #[MapDataInput] AbandonReadingDataInput $input,
        AbandonReadingUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/readings/{id}/reopen', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, « En cours » again: what it earned taken back.', content: new OA\JsonContent(ref: new Model(type: ReadingDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    public function reopenReading(int $id, ReopenReadingUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }
}
