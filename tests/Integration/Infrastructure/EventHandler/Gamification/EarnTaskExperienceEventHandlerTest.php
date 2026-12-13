<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Todo\TaskUpdatedEvent;
use App\Domain\DTO\Input\Todo\UpdateTaskDataInput;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Fixtures\Todo\TaskFixtures;
use App\Fixtures\User\UserFixtures;
use App\Infrastructure\EventHandler\Gamification\EarnTaskExperienceEventHandler;
use App\Tests\Integration\Infrastructure\EventHandler\EventHandlerTestTrait;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Todo\CompleteTaskUseCase;
use App\UseCase\Todo\DeleteTaskUseCase;
use App\UseCase\Todo\ReopenTaskUseCase;
use App\UseCase\Todo\UpdateTaskUseCase;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A done task earns by its priority, to its category's stat, a subtask as much as a task: Alice's
 * present is high priority, filed in Home (Volonté) — 50; her invoice, done already, is normal,
 * filed in Work. Packing the kitchen, a subtask of moving the flat (high, Home), is low and filed
 * in nothing — 20 to Volonté.
 */
final class EarnTaskExperienceEventHandlerTest extends KernelTestCase
{
    use EventHandlerTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private int $aliceId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadFixtures(TaskFixtures::class);
        $this->aliceId = $this->getReference(UserFixtures::ALICE, UserDataModel::class)->id ?? throw new LogicException('No id.');
    }

    public function testATaskDoneEarnsByItsPriorityInItsCategorysStat(): void
    {
        $this->handle($this->eventRaisedBy(TaskUpdatedEvent::class, fn () => $this->complete(TaskFixtures::ALICE_PLAIN)));

        self::assertSame([StatRegistry::WILLPOWER => 50], $this->experience());
    }

    public function testASubtaskDoneEarnsByItsOwnPriorityInItsOwnCategorysStat(): void
    {
        $event = $this->eventRaisedBy(TaskUpdatedEvent::class, fn () => $this->complete(TaskFixtures::ALICE_SUBTASK_OPEN));

        self::assertTrue($event->completes);
        $this->handle($event);
        self::assertSame([StatRegistry::WILLPOWER => 20], $this->experience());
    }

    public function testTheParentOfSubtasksStillEarnsInFull(): void
    {
        $this->handle($this->eventRaisedBy(TaskUpdatedEvent::class, fn () => $this->complete(TaskFixtures::ALICE_SUBTASK_OPEN)));
        $this->handle($this->eventRaisedBy(TaskUpdatedEvent::class, fn () => $this->complete(TaskFixtures::ALICE_WITH_SUBTASKS)));

        self::assertSame([StatRegistry::WILLPOWER => 20 + 50], $this->experience());
    }

    public function testReopeningTakesBackWhatItEarned(): void
    {
        $this->withHandlers(fn () => $this->complete(TaskFixtures::ALICE_PLAIN));
        self::assertSame([StatRegistry::WILLPOWER => 50], $this->experience());

        $this->handle($this->eventRaisedBy(TaskUpdatedEvent::class, fn () => $this->reopen(TaskFixtures::ALICE_PLAIN)));

        self::assertSame([], $this->experience());
    }

    /** What was earned stays as it was earned: lowering a done task's priority moves nothing. */
    public function testEditingADoneTaskMovesNothing(): void
    {
        $this->withHandlers(fn () => $this->complete(TaskFixtures::ALICE_PLAIN));
        $task = $this->getReference(TaskFixtures::ALICE_PLAIN, TaskDataModel::class);

        $event = $this->eventRaisedBy(TaskUpdatedEvent::class, fn () => self::getContainer()->get(UpdateTaskUseCase::class)->execute(
            $this->currentUser($this->aliceId),
            $task->id ?? 0,
            new UpdateTaskDataInput('Buy a present', priority: 'low'),
        ));

        self::assertFalse($event->completes);
        self::assertFalse($event->reopens);
        $this->assertQueryCountAtMost(fn () => $event, fn (EventInterface $event) => $this->handle($event), max: 0);
        self::assertSame([StatRegistry::WILLPOWER => 50], $this->experience());
    }

    /** Deleting is putting away, not taking back: the experience stays. */
    public function testDeletingADoneTaskKeepsWhatItEarned(): void
    {
        $this->withHandlers(fn () => $this->complete(TaskFixtures::ALICE_PLAIN));
        $task = $this->getReference(TaskFixtures::ALICE_PLAIN, TaskDataModel::class);

        $this->withHandlers(fn () => self::getContainer()->get(DeleteTaskUseCase::class)->execute($this->currentUser($this->aliceId), $task->id ?? 0));

        self::assertSame([StatRegistry::WILLPOWER => 50], $this->experience());
    }

    public function testEarningStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(TaskUpdatedEvent::class, fn () => $this->complete(TaskFixtures::ALICE_PLAIN)),
            fn (EventInterface $event) => $this->handle($event),
            // One INSERT.
            max: 1,
        );
    }

    public function testTakingBackStaysWithinItsQueryBudget(): void
    {
        $this->withHandlers(fn () => $this->complete(TaskFixtures::ALICE_PLAIN));

        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(TaskUpdatedEvent::class, fn () => $this->reopen(TaskFixtures::ALICE_PLAIN)),
            fn (EventInterface $event) => $this->handle($event),
            // One DELETE, whatever the number of gains.
            max: 1,
        );
    }

    private function handler(): EarnTaskExperienceEventHandler
    {
        return self::getContainer()->get(EarnTaskExperienceEventHandler::class);
    }

    private function complete(string $reference): void
    {
        $task = $this->getReference($reference, TaskDataModel::class);
        self::getContainer()->get(CompleteTaskUseCase::class)->execute($this->currentUser($this->aliceId), $task->id ?? 0);
    }

    private function reopen(string $reference): void
    {
        $task = $this->getReference($reference, TaskDataModel::class);
        self::getContainer()->get(ReopenTaskUseCase::class)->execute($this->currentUser($this->aliceId), $task->id ?? 0);
    }

    /** @return array<string, int> */
    private function experience(): array
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ExperienceGainProviderGateway::class)->sumByStatForOwner($this->currentUser($this->aliceId));
    }
}
