<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\DataModelFactory\Gamification;

use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\DataModel\Habits\HabitSubscriptionDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Registry\Gamification\StatRegistry;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** A gain belongs to its source's owner and points at the source, and only at it. */
final class ExperienceGainDataModelFactoryTest extends TestCase
{
    public function testAGainForATask(): void
    {
        $task = new TaskDataModel();
        $task->owner = new UserDataModel();
        $earnedAt = new DateTimeImmutable('2026-12-13T10:00:00+00:00');

        $gain = (new ExperienceGainDataModelFactory())->buildForTask($task, StatRegistry::STRENGTH, 30, $earnedAt);

        self::assertSame($task->owner, $gain->owner);
        self::assertSame(StatRegistry::STRENGTH, $gain->stat);
        self::assertSame(30, $gain->amount);
        self::assertSame($earnedAt, $gain->earnedAt);
        self::assertSame($task, $gain->task);
        self::assertNull($gain->habitEntry);
        self::assertNull($gain->id);
    }

    public function testAGainForAHabitDay(): void
    {
        $subscription = new HabitSubscriptionDataModel();
        $subscription->owner = new UserDataModel();
        $entry = new HabitEntryDataModel();
        $entry->subscription = $subscription;
        $earnedAt = new DateTimeImmutable('2026-12-13T10:00:00+00:00');

        $gain = (new ExperienceGainDataModelFactory())->buildForHabitEntry($entry, StatRegistry::WILLPOWER, 22, $earnedAt);

        self::assertSame($subscription->owner, $gain->owner);
        self::assertSame(StatRegistry::WILLPOWER, $gain->stat);
        self::assertSame(22, $gain->amount);
        self::assertSame($earnedAt, $gain->earnedAt);
        self::assertSame($entry, $gain->habitEntry);
        self::assertNull($gain->task);
    }
}
