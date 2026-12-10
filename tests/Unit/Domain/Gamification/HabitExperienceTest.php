<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Gamification;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\DataModel\Habits\HabitDataModel;
use App\Domain\DTO\DataModel\Habits\HabitSubscriptionDataModel;
use App\Domain\Gamification\HabitExperience;
use App\Domain\Registry\Gamification\StatRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** 20 a day, +10 % from 7 days of run, +15 % from 4 weeks, +20 % from 12 weeks. */
final class HabitExperienceTest extends TestCase
{
    /** @return iterable<string, array{int, int}> */
    public static function runs(): iterable
    {
        yield 'no run' => [0, 20];
        yield 'six days' => [6, 20];
        yield 'the seventh day already earns its bonus' => [7, 22];
        yield 'twenty-seven days' => [27, 22];
        yield 'four weeks' => [28, 23];
        yield 'eighty-three days' => [83, 23];
        yield 'twelve weeks' => [84, 24];
        yield 'a year' => [365, 24];
    }

    #[DataProvider('runs')]
    public function testADayKeptEarnsByTheRunItExtends(int $runLength, int $amount): void
    {
        self::assertSame($amount, (new HabitExperience())->amountFor($runLength));
    }

    public function testItFeedsItsCategorysStat(): void
    {
        $category = new CategoryDataModel();
        $category->stat = StatRegistry::SPIRIT;

        self::assertSame(StatRegistry::SPIRIT, (new HabitExperience())->statFor($this->subscription($category)));
    }

    public function testAHabitInNoCategoryFeedsWillpower(): void
    {
        self::assertSame(StatRegistry::WILLPOWER, (new HabitExperience())->statFor($this->subscription(null)));
    }

    private function subscription(?CategoryDataModel $category): HabitSubscriptionDataModel
    {
        $habit = new HabitDataModel();
        $habit->category = $category;
        $subscription = new HabitSubscriptionDataModel();
        $subscription->habit = $habit;

        return $subscription;
    }
}
