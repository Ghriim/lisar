<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Gamification\XpEvaluator;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gamification\XpEvaluator\TaskXpEvaluator;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Todo\TaskPriorityRegistry;
use App\Infrastructure\Clock\DayClock;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/** 20 low, 30 normal, 50 high, to the category's stat — Volonté in none; a subtask as much as a task. */
final class TaskXpEvaluatorTest extends TestCase
{
    private const string NOW = '2026-12-13T10:00:00+00:00';

    private TaskXpEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $clock = new DayClock(new MockClock(new DateTimeImmutable(self::NOW)), 'Europe/Paris');
        $this->evaluator = new TaskXpEvaluator(new ExperienceGainDataModelFactory(), $clock);
    }

    /** @return iterable<string, array{string, int}> */
    public static function priorities(): iterable
    {
        yield 'low' => [TaskPriorityRegistry::LOW, 20];
        yield 'normal' => [TaskPriorityRegistry::NORMAL, 30];
        yield 'high' => [TaskPriorityRegistry::HIGH, 50];
    }

    #[DataProvider('priorities')]
    public function testARootTaskEarnsByItsPriority(string $priority, int $amount): void
    {
        $task = $this->task();
        $task->priority = $priority;

        $gains = $this->evaluator->evaluate($task);

        self::assertCount(1, $gains);
        self::assertSame($amount, $gains[0]->amount);
    }

    public function testASubtaskEarnsByItsOwnPriorityInItsOwnCategorysStat(): void
    {
        $parentCategory = new CategoryDataModel();
        $parentCategory->stat = StatRegistry::STRENGTH;
        $parent = $this->task();
        $parent->priority = TaskPriorityRegistry::HIGH;
        $parent->category = $parentCategory;

        $category = new CategoryDataModel();
        $category->stat = StatRegistry::SPIRIT;
        $task = $this->task();
        $task->parent = $parent;
        $task->priority = TaskPriorityRegistry::LOW;
        $task->category = $category;

        $gains = $this->evaluator->evaluate($task);

        self::assertCount(1, $gains);
        self::assertSame(20, $gains[0]->amount);
        self::assertSame(StatRegistry::SPIRIT, $gains[0]->stat);
    }

    public function testItFeedsItsCategorysStat(): void
    {
        $category = new CategoryDataModel();
        $category->stat = StatRegistry::STRENGTH;
        $task = $this->task();
        $task->category = $category;

        self::assertSame(StatRegistry::STRENGTH, $this->evaluator->evaluate($task)[0]->stat);
    }

    public function testATaskFiledInNoCategoryFeedsWillpower(): void
    {
        self::assertSame(StatRegistry::WILLPOWER, $this->evaluator->evaluate($this->task())[0]->stat);
    }

    public function testTheGainIsTheTasksAndEarnedWhenItWasDone(): void
    {
        $task = $this->task();
        $task->completedAt = new DateTimeImmutable('2026-12-12T18:30:00+00:00');

        $gain = $this->evaluator->evaluate($task)[0];

        self::assertSame($task, $gain->task);
        self::assertSame($task->owner, $gain->owner);
        self::assertEquals($task->completedAt, $gain->earnedAt);
    }

    public function testATaskNotDoneYetIsAnsweredAsEarnedNow(): void
    {
        self::assertEquals(new DateTimeImmutable(self::NOW), $this->evaluator->evaluate($this->task())[0]->earnedAt);
    }

    private function task(): TaskDataModel
    {
        $task = new TaskDataModel();
        $task->owner = new UserDataModel();

        return $task;
    }
}
