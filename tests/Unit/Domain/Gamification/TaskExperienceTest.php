<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Gamification;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\Gamification\TaskExperience;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Todo\TaskPriorityRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** 20 low, 30 normal, 50 high, to the category's stat — Volonté in none; a subtask earns nothing. */
final class TaskExperienceTest extends TestCase
{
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
        $task = new TaskDataModel();
        $task->priority = $priority;

        self::assertSame($amount, (new TaskExperience())->amountFor($task));
    }

    public function testASubtaskEarnsNothing(): void
    {
        $task = new TaskDataModel();
        $task->parent = new TaskDataModel();

        self::assertNull((new TaskExperience())->amountFor($task));
    }

    public function testItFeedsItsCategorysStat(): void
    {
        $category = new CategoryDataModel();
        $category->stat = StatRegistry::STRENGTH;
        $task = new TaskDataModel();
        $task->category = $category;

        self::assertSame(StatRegistry::STRENGTH, (new TaskExperience())->statFor($task));
    }

    public function testATaskFiledInNoCategoryFeedsWillpower(): void
    {
        self::assertSame(StatRegistry::WILLPOWER, (new TaskExperience())->statFor(new TaskDataModel()));
    }
}
