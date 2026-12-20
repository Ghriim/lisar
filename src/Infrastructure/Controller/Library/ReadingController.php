<?php

declare(strict_types=1);

namespace App\Infrastructure\Controller\Library;

use App\Domain\DTO\Input\Library\AbandonReadingDataInput;
use App\Domain\DTO\Input\Library\UpdateReadingEditionDataInput;
use App\Domain\DTO\Input\Library\UpdateReadingPositionDataInput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Infrastructure\Controller\AbstractBaseController;
use App\Infrastructure\HttpKernel\Attribute\MapDataInput;
use App\UseCase\Library\AbandonReadingUseCase;
use App\UseCase\Library\AcquireReadingUseCase;
use App\UseCase\Library\DeleteReadingUseCase;
use App\UseCase\Library\FinishReadingUseCase;
use App\UseCase\Library\ReopenReadingUseCase;
use App\UseCase\Library\StartReadingUseCase;
use App\UseCase\Library\UpdateReadingEditionUseCase;
use App\UseCase\Library\UpdateReadingPositionUseCase;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The readings of the books in the account's library, one time through a book each. Every route
 * works on the account the access token belongs to, and answers with the whole library book the
 * reading is of, its other readings included: someone else's reading is refused.
 */
#[OA\Tag(name: 'Library')]
final class ReadingController extends AbstractBaseController
{
    #[Route('/api/me/readings/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_DELETE)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Deleted, and what it earned taken back.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'The book\'s last reading: it goes with the book.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    public function deleteReading(int $id, DeleteReadingUseCase $useCase): JsonResponse
    {
        $useCase->execute($this->getCurrentUser(), $id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/me/readings/{id}/position', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateReadingPositionDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, at its new page.', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Not « En cours », or a page beyond its edition.')]
    public function updateReadingPosition(
        int $id,
        #[MapDataInput] UpdateReadingPositionDataInput $input,
        UpdateReadingPositionUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/readings/{id}/edition', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateReadingEditionDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The library book, the reading in its new edition.', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid payload, a reading ended, an edition not of the book, or one of the same format ending before the reading\'s position.')]
    public function updateReadingEdition(
        int $id,
        #[MapDataInput] UpdateReadingEditionDataInput $input,
        UpdateReadingEditionUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/readings/{id}/acquire', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The book is had: the reading, « À lire ».', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Neither « Envie » nor « À lire ».')]
    public function acquireReading(int $id, AcquireReadingUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/readings/{id}/start', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, « En cours ».', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Ended: reopened, not started.')]
    public function startReading(int $id, StartReadingUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/readings/{id}/finish', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, « Lu »: it earned.', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: '« Abandonné »: reopened first.')]
    public function finishReading(int $id, FinishReadingUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/readings/{id}/abandon', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: AbandonReadingDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, « Abandonné » at that page: it earned.', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: '« Lu »: reopened first; or a stopping page not before the edition\'s last.')]
    public function abandonReading(
        int $id,
        #[MapDataInput] AbandonReadingDataInput $input,
        AbandonReadingUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/readings/{id}/reopen', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reading, « En cours » again: what it earned taken back.', content: new OA\JsonContent(ref: new Model(type: UserBookDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such reading on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Another reading of the book is open.')]
    public function reopenReading(int $id, ReopenReadingUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }
}
