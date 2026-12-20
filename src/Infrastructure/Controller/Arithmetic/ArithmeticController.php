<?php

declare(strict_types=1);

namespace App\Infrastructure\Controller\Arithmetic;

use App\Domain\DTO\Input\Arithmetic\CreateArithmeticSessionDataInput;
use App\Domain\DTO\Input\Arithmetic\ListArithmeticSessionsDataInput;
use App\Domain\DTO\Input\Arithmetic\UpdateArithmeticQuestionDataInput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticOverviewDataOutput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticSessionDataOutput;
use App\Infrastructure\Controller\AbstractBaseController;
use App\Infrastructure\HttpKernel\Attribute\MapDataInput;
use App\UseCase\Arithmetic\CreateArithmeticSessionUseCase;
use App\UseCase\Arithmetic\GetArithmeticOverviewUseCase;
use App\UseCase\Arithmetic\ListArithmeticSessionsUseCase;
use App\UseCase\Arithmetic\UpdateArithmeticQuestionUseCase;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Mental arithmetic: sessions of 60 seconds at a level, the server drawing each calculation and
 * correcting each answer. Every route works on the sessions of the account the access token belongs
 * to: someone else's calculation is answered as not found.
 */
#[OA\Tag(name: 'Arithmetic')]
final class ArithmeticController extends AbstractBaseController
{
    #[Route('/api/me/arithmetic', methods: Request::METHOD_GET)]
    #[OA\Response(response: Response::HTTP_OK, description: 'The five levels, open or not, with their record and what a right answer earns; what mental arithmetic earned today, and the ceiling.', content: new OA\JsonContent(ref: new Model(type: ArithmeticOverviewDataOutput::class)))]
    public function getArithmeticOverview(GetArithmeticOverviewUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser()));
    }

    #[Route('/api/me/arithmetic/sessions', methods: Request::METHOD_GET)]
    #[OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'perPage', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The sessions, the latest started first, in the paginated envelope: items, total, page, perPage.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: new Model(type: ArithmeticSessionDataOutput::class))),
                new OA\Property(property: 'total', type: 'integer'),
                new OA\Property(property: 'page', type: 'integer'),
                new OA\Property(property: 'perPage', type: 'integer'),
            ],
        ),
    )]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid page or perPage.')]
    public function listArithmeticSessions(
        #[MapDataInput] ListArithmeticSessionsDataInput $input,
        ListArithmeticSessionsUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input));
    }

    #[Route('/api/me/arithmetic/sessions', methods: Request::METHOD_POST)]
    #[OA\RequestBody(required: true, content: new Model(type: CreateArithmeticSessionDataInput::class))]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'Started now, with its first calculation.', content: new OA\JsonContent(ref: new Model(type: ArithmeticSessionDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'No level, not one of the five, or not open yet.')]
    public function createArithmeticSession(
        #[MapDataInput] CreateArithmeticSessionDataInput $input,
        CreateArithmeticSessionUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input), Response::HTTP_CREATED);
    }

    #[Route('/api/me/arithmetic/questions/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateArithmeticQuestionDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The session: the calculation corrected, and the next one.', content: new OA\JsonContent(ref: new Model(type: ArithmeticSessionDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such calculation on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'No answer, a calculation answered already, or its session over.')]
    public function updateArithmeticQuestion(
        int $id,
        #[MapDataInput] UpdateArithmeticQuestionDataInput $input,
        UpdateArithmeticQuestionUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }
}
