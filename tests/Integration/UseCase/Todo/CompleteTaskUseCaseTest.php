<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Todo;

use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Event\Todo\TaskUpdatedEvent;
use App\Domain\Exception\ValidationException;
use App\Domain\Gateway\Provider\Todo\TaskProviderGateway;
use App\Domain\Registry\Todo\TaskStateRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Todo\TaskClosableConstraint;
use App\Domain\Validation\Validator\Todo\CompleteTaskValidator;
use App\Fixtures\Todo\TaskFixtures;
use App\Fixtures\User\UserFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Todo\CompleteTaskUseCase;
use App\UseCase\Todo\GetTaskUseCase;
use DateTimeImmutable;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

use const DATE_ATOM;

final class CompleteTaskUseCaseTest extends KernelTestCase
{
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private CompleteTaskUseCase $useCase;
    private TaskProviderGateway $taskProviderGateway;
    private UserDataModel $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(CompleteTaskUseCase::class);
        $this->taskProviderGateway = self::getContainer()->get(TaskProviderGateway::class);

        $this->loadFixtures(TaskFixtures::class);

        $this->alice = $this->getReference(UserFixtures::ALICE, UserDataModel::class);
    }

    public function testItTicksATaskOff(): void
    {
        $task = $this->getReference(TaskFixtures::ALICE_PLAIN, TaskDataModel::class);

        $output = $this->useCase->execute($this->currentUser($this->aliceId()), $task->id ?? 0);

        self::assertSame(TaskStateRegistry::DONE, $output->state);
        self::assertNotNull($output->completedAt);

        // Re-read through the gateway: assert it was really persisted.
        $reread = $this->taskProviderGateway->findOneById($task->id ?? 0);
        self::assertNotNull($reread);
        self::assertNotNull($reread->completedAt);
    }

    public function testItRefusesAParentWhoseSubtaskIsStillOpen(): void
    {
        $task = $this->getReference(TaskFixtures::ALICE_WITH_SUBTASKS, TaskDataModel::class);

        try {
            $this->useCase->execute($this->currentUser($this->aliceId()), $task->id ?? 0);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(CompleteTaskValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame([TaskClosableConstraint::TASK_HAS_OPEN_SUBTASKS], $exception->violations['id']);
        }

        $reread = $this->taskProviderGateway->findOneById($task->id ?? 0);
        self::assertNotNull($reread);
        self::assertNull($reread->completedAt);
    }

    public function testAParentBecomesClosableOnceEverySubtaskIsDone(): void
    {
        $parent = $this->getReference(TaskFixtures::ALICE_WITH_SUBTASKS, TaskDataModel::class);
        $openSubtask = $this->getReference(TaskFixtures::ALICE_SUBTASK_OPEN, TaskDataModel::class);

        $this->useCase->execute($this->currentUser($this->aliceId()), $openSubtask->id ?? 0);

        $readyToClose = self::getContainer()->get(GetTaskUseCase::class)
            ->execute($this->currentUser($this->aliceId()), $parent->id ?? 0);
        self::assertSame(TaskStateRegistry::READY_TO_CLOSE, $readyToClose->state);

        self::assertSame(
            TaskStateRegistry::DONE,
            $this->useCase->execute($this->currentUser($this->aliceId()), $parent->id ?? 0)->state,
        );
    }

    /**
     * Closing a parent never closes its subtasks: they were all done already, and nothing is
     * ticked off on the person's behalf.
     */
    public function testClosingAParentLeavesItsSubtasksAsTheyWere(): void
    {
        $parent = $this->getReference(TaskFixtures::ALICE_WITH_SUBTASKS, TaskDataModel::class);
        $openSubtask = $this->getReference(TaskFixtures::ALICE_SUBTASK_OPEN, TaskDataModel::class);
        $doneSubtask = $this->getReference(TaskFixtures::ALICE_SUBTASK_DONE, TaskDataModel::class);

        $completedAtBefore = $doneSubtask->completedAt;

        $this->useCase->execute($this->currentUser($this->aliceId()), $openSubtask->id ?? 0);
        $this->useCase->execute($this->currentUser($this->aliceId()), $parent->id ?? 0);

        $reread = $this->taskProviderGateway->findOneById($doneSubtask->id ?? 0);
        self::assertNotNull($reread);
        self::assertSame(
            $completedAtBefore?->format(DATE_ATOM),
            $reread->completedAt?->format(DATE_ATOM),
        );
    }

    public function testItIsIdempotent(): void
    {
        $task = $this->getReference(TaskFixtures::ALICE_DONE, TaskDataModel::class);
        $completedAtBefore = $task->completedAt;

        $output = $this->useCase->execute($this->currentUser($this->aliceId()), $task->id ?? 0);

        self::assertSame(TaskStateRegistry::DONE, $output->state);
        self::assertSame($completedAtBefore?->format(DATE_ATOM), $output->completedAt ? (new DateTimeImmutable($output->completedAt))->format(DATE_ATOM) : null);
    }

    public function testItRefusesAnotherAccountsTask(): void
    {
        $task = $this->getReference(TaskFixtures::ALICE_PLAIN, TaskDataModel::class);
        $admin = $this->getReference(UserFixtures::ADMIN, UserDataModel::class);

        try {
            $this->useCase->execute($this->currentUser($admin->id ?? 0), $task->id ?? 0);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }
    }

    public function testCompletingATaskStaysWithinItsQueryBudget(): void
    {
        $aliceId = $this->aliceId();
        $taskId = $this->getReference(TaskFixtures::ALICE_PLAIN, TaskDataModel::class)->id ?? 0;

        $this->assertQueryCountAtMost(
            fn () => $this->currentUser($aliceId),
            fn (UserDataModel $currentUser) => $this->useCase->execute($currentUser, $taskId),
        );
    }

    /** Ticking it off says so: its experience is the handler's to earn. */
    public function testItRaisesTheTaskUpdate(): void
    {
        $task = $this->getReference(TaskFixtures::ALICE_PLAIN, TaskDataModel::class);

        $this->useCase->execute($this->currentUser($this->aliceId()), $task->id ?? 0);

        $event = $this->assertEventRaised(TaskUpdatedEvent::class);
        self::assertSame($task->id, $event->task->id);
        self::assertTrue($event->completes);
        self::assertFalse($event->reopens);
    }

    private function aliceId(): int
    {
        return $this->alice->id ?? throw new LogicException('Alice was not seeded.');
    }
}
