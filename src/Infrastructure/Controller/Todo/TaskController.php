<?php

declare(strict_types=1);

namespace App\Infrastructure\Controller\Todo;

use App\Domain\DTO\Input\Todo\CreateTaskDataInput;
use App\Domain\DTO\Input\Todo\ListTasksDataInput;
use App\Domain\DTO\Input\Todo\UpdateTaskDataInput;
use App\Domain\DTO\Output\Todo\TaskDataOutput;
use App\Infrastructure\Controller\AbstractBaseController;
use App\Infrastructure\HttpKernel\Attribute\MapDataInput;
use App\UseCase\Todo\CompleteTaskUseCase;
use App\UseCase\Todo\CreateTaskUseCase;
use App\UseCase\Todo\DeleteTaskUseCase;
use App\UseCase\Todo\FavoriteTaskUseCase;
use App\UseCase\Todo\GetTaskUseCase;
use App\UseCase\Todo\ListOverviewTasksUseCase;
use App\UseCase\Todo\ListTasksUseCase;
use App\UseCase\Todo\ReopenTaskUseCase;
use App\UseCase\Todo\UnfavoriteTaskUseCase;
use App\UseCase\Todo\UpdateTaskUseCase;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The todo list. Every route works on the tasks of the account the access token belongs to:
 * someone else's task is answered as not found.
 */
#[OA\Tag(name: 'Tasks')]
final class TaskController extends AbstractBaseController
{
    #[Route('/api/me/tasks', methods: Request::METHOD_GET)]
    #[OA\Parameter(
        name: 'isDone',
        in: 'query',
        description: 'False (the default) for the list, true for the completed view.',
        schema: new OA\Schema(type: 'boolean', default: false),
    )]
    #[OA\Parameter(
        name: 'todoId',
        in: 'query',
        description: 'The TODO to list, active; the account\'s default when left out.',
        schema: new OA\Schema(type: 'integer'),
    )]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Root tasks of that TODO with their subtasks nested, by category then by priority.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: TaskDataOutput::class))),
    )]
    public function listTasks(
        #[MapDataInput] ListTasksDataInput $input,
        ListTasksUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input));
    }

    #[Route('/api/me/tasks/overview', methods: Request::METHOD_GET)]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Across the active TODOs: open tasks due today or late, open favourite ones, and those due by today done today. Root tasks, subtasks nested, by category then by priority.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: TaskDataOutput::class))),
    )]
    public function listOverviewTasks(ListOverviewTasksUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser()));
    }

    #[Route('/api/me/tasks', methods: Request::METHOD_POST)]
    #[OA\RequestBody(required: true, content: new Model(type: CreateTaskDataInput::class))]
    #[OA\Response(
        response: Response::HTTP_CREATED,
        description: 'The task was created. Set parentId to create a subtask.',
        content: new OA\JsonContent(ref: new Model(type: TaskDataOutput::class)),
    )]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid payload.')]
    public function createTask(
        #[MapDataInput] CreateTaskDataInput $input,
        CreateTaskUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input), Response::HTTP_CREATED);
    }

    #[Route('/api/me/tasks/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_GET)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The task, with its subtasks.', content: new OA\JsonContent(ref: new Model(type: TaskDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such task on this account.')]
    public function getTask(int $id, GetTaskUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/tasks/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateTaskDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The task as it now stands.', content: new OA\JsonContent(ref: new Model(type: TaskDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such task on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid payload.')]
    public function updateTask(
        int $id,
        #[MapDataInput] UpdateTaskDataInput $input,
        UpdateTaskUseCase $useCase,
    ): JsonResponse {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/api/me/tasks/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_DELETE)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Deleted, with its subtasks.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such task on this account.')]
    public function deleteTask(int $id, DeleteTaskUseCase $useCase): JsonResponse
    {
        $useCase->execute($this->getCurrentUser(), $id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/me/tasks/{id}/complete', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The task, ticked off.', content: new OA\JsonContent(ref: new Model(type: TaskDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such task on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A subtask is still open.')]
    public function completeTask(int $id, CompleteTaskUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/tasks/{id}/reopen', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The task, back on the list.', content: new OA\JsonContent(ref: new Model(type: TaskDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such task on this account.')]
    public function reopenTask(int $id, ReopenTaskUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/tasks/{id}/favorite', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The task, starred.', content: new OA\JsonContent(ref: new Model(type: TaskDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such task on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A subtask, or a task in an archived TODO.')]
    public function favoriteTask(int $id, FavoriteTaskUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }

    #[Route('/api/me/tasks/{id}/unfavorite', requirements: ['id' => '\d+'], methods: Request::METHOD_POST)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The task, its star taken back.', content: new OA\JsonContent(ref: new Model(type: TaskDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No such task on this account.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A subtask, or a task in an archived TODO.')]
    public function unfavoriteTask(int $id, UnfavoriteTaskUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id));
    }
}
