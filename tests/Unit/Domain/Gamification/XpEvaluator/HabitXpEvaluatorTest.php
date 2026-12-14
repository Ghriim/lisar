<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Gamification\XpEvaluator;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\DataModel\Habits\HabitSubscriptionDataModel;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gamification\XpEvaluator\HabitXpEvaluator;
use App\Domain\Gateway\Provider\Habits\HabitEntryProviderGateway;
use App\Domain\Gateway\Provider\Planning\HabitPlanningEntryProviderGateway;
use App\Domain\Planning\HabitPlanningCalendar;
use App\Domain\Planning\HabitRun;
use App\Domain\Planning\PlanningRule;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Infrastructure\Clock\DayClock;
use App\Tests\CurrentUserTrait;
use App\Tests\PlanningEntryTrait;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * 20 a day, +10 % from 7 days of run, +15 % from 4 weeks, +20 % from 12 weeks. Today is Sunday 13
 * December 2026; the habit is planned every day since 1 January, and kept the days the test says.
 */
#[AllowMockObjectsWithoutExpectations]
final class HabitXpEvaluatorTest extends TestCase
{
    use CurrentUserTrait;
    use PlanningEntryTrait;

    private const string TODAY = '2026-12-13';

    private HabitSubscriptionDataModel $subscription;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subscription = $this->subscriptionOf($this->anyCurrentUser());
    }

    /** @return iterable<string, array{int, int}> */
    public static function runs(): iterable
    {
        yield 'a first day' => [1, 20];
        yield 'six days' => [6, 20];
        yield 'the seventh day already earns its bonus' => [7, 22];
        yield 'twenty-seven days' => [27, 22];
        yield 'four weeks' => [28, 23];
        yield 'eighty-three days' => [83, 23];
        yield 'twelve weeks' => [84, 24];
        yield 'three hundred days' => [300, 24];
    }

    #[DataProvider('runs')]
    public function testADayKeptEarnsByTheRunItExtends(int $runLength, int $amount): void
    {
        $gains = $this->evaluator($runLength)->evaluate($this->today());

        self::assertCount(1, $gains);
        self::assertSame($amount, $gains[0]->amount);
    }

    public function testItFeedsItsCategorysStat(): void
    {
        $category = new CategoryDataModel();
        $category->stat = StatRegistry::SPIRIT;
        $this->subscription->habit->category = $category;

        self::assertSame(StatRegistry::SPIRIT, $this->evaluator(1)->evaluate($this->today())[0]->stat);
    }

    public function testAHabitInNoCategoryFeedsWillpower(): void
    {
        self::assertSame(StatRegistry::WILLPOWER, $this->evaluator(1)->evaluate($this->today())[0]->stat);
    }

    public function testTheGainIsTheDaysAndEarnedWhenItWasKept(): void
    {
        $day = $this->today();
        $day->completedAt = new DateTimeImmutable('2026-12-13T07:45:00+00:00');

        $gain = $this->evaluator(1)->evaluate($day)[0];

        self::assertSame($day, $gain->habitEntry);
        self::assertSame($this->subscription->owner, $gain->owner);
        self::assertEquals($day->completedAt, $gain->earnedAt);
    }

    /** The habit kept the `$runLength` days up to today, today included, and missed the one before. */
    private function evaluator(int $runLength): HabitXpEvaluator
    {
        $planningEntry = $this->habitEntry(1, $this->subscription, [1, 2, 3, 4, 5, 6, 7]);
        $planningEntry->startDate = new DateTimeImmutable('2026-01-01');
        $planningEntries = $this->createStub(HabitPlanningEntryProviderGateway::class);
        $planningEntries->method('findForSubscription')->willReturn([$planningEntry]);

        $habitDays = [];
        for ($daysAgo = $runLength; $daysAgo >= 0; --$daysAgo) {
            $day = (new DateTimeImmutable(self::TODAY))->modify(sprintf('-%d days', $daysAgo))->format('Y-m-d');
            $habitDays[] = $this->habitDay($this->subscription, $day, $daysAgo < $runLength);
        }
        $entries = $this->createStub(HabitEntryProviderGateway::class);
        $entries->method('findForSubscriptionSince')->willReturn($habitDays);

        $clock = new DayClock(new MockClock(new DateTimeImmutable(self::TODAY.'T10:00:00+00:00')), 'Europe/Paris');

        return new HabitXpEvaluator(
            new ExperienceGainDataModelFactory(),
            new HabitRun(),
            new HabitPlanningCalendar(new PlanningRule(), $clock),
            $planningEntries,
            $entries,
            $clock,
        );
    }

    private function today(): HabitEntryDataModel
    {
        return $this->habitDay($this->subscription, self::TODAY);
    }
}
