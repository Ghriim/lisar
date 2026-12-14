<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\DataModel\Habits\HabitSubscriptionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Habits\HabitEntryCreatedEvent;
use App\Domain\DTO\Event\Habits\HabitEntryUpdatedEvent;
use App\Domain\DTO\Input\Tracking\Step\SaveStepDayDataInput;
use App\Domain\Factory\DataModelFactory\Planning\HabitPlanningEntryDataModelFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Persister\Habits\HabitEntryPersisterGateway;
use App\Domain\Gateway\Persister\Planning\HabitPlanningEntryPersisterGateway;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Habits\HabitSourceRegistry;
use App\Fixtures\Habits\HabitFixtures;
use App\Fixtures\Habits\HabitSubscriptionFixtures;
use App\Fixtures\User\UserFixtures;
use App\Infrastructure\EventHandler\Gamification\EarnHabitExperienceEventHandler;
use App\Tests\Integration\Infrastructure\EventHandler\EventHandlerTestTrait;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\Tests\Integration\UseCase\Habits\HabitTestTrait;
use App\UseCase\Habits\CompleteHabitUseCase;
use App\UseCase\Habits\UncompleteHabitUseCase;
use App\UseCase\Tracking\Step\SaveStepDayUseCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

use function sprintf;

/**
 * A kept habit day earns 20, more on a long run, to its category's stat: Alice reads (Home, which
 * feeds Volonté) and walks (no category, Volonté too), neither planned yet — both count every day.
 * A run is read back to where the habit's planning starts: the tests that need one plan it.
 */
final class EarnHabitExperienceEventHandlerTest extends KernelTestCase
{
    use EventHandlerTestTrait;
    use HabitTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private UserDataModel $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadFixtures(HabitSubscriptionFixtures::class);
        $this->alice = $this->getReference(UserFixtures::ALICE, UserDataModel::class);
    }

    public function testADayKeptEarnsTwenty(): void
    {
        $this->handle($this->eventRaisedBy(HabitEntryCreatedEvent::class, fn () => $this->tickReading()));

        self::assertSame([StatRegistry::WILLPOWER => 20], $this->experience());
    }

    /** Six days kept before today: today is the seventh day of the run, and earns +10 %. */
    public function testTheSeventhDayOfARunEarnsItsBonus(): void
    {
        $this->keepReadingOnTheDaysBefore(6);

        $this->handle($this->eventRaisedBy(HabitEntryCreatedEvent::class, fn () => $this->tickReading()));

        self::assertSame(22, $this->experience()[StatRegistry::WILLPOWER] ?? 0);
    }

    public function testUntickingTakesBackWhatItEarned(): void
    {
        $this->withHandlers(fn () => $this->tickReading());
        self::assertSame([StatRegistry::WILLPOWER => 20], $this->experience());

        $this->handle($this->eventRaisedBy(HabitEntryUpdatedEvent::class, fn () => $this->untickReading()));

        self::assertSame([], $this->experience());
    }

    /** Ticked again, the day earns again — once: the first gain went with the untick. */
    public function testTickingAgainEarnsOnce(): void
    {
        $this->withHandlers(fn () => $this->tickReading());
        $this->withHandlers(fn () => $this->untickReading());

        $event = $this->eventRaisedBy(HabitEntryUpdatedEvent::class, fn () => $this->tickReading());
        self::assertTrue($event->keeps);
        $this->handle($event);

        self::assertSame([StatRegistry::WILLPOWER => 20], $this->experience());
    }

    /** A tracker keeps the walk from its own handler: the day earns all the same. */
    public function testADayATrackerKeepsEarnsToo(): void
    {
        $this->withHandlers(fn () => self::getContainer()->get(SaveStepDayUseCase::class)->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(8432)));

        self::assertSame([StatRegistry::WILLPOWER => 20], $this->experience());
    }

    public function testEarningStaysWithinItsQueryBudget(): void
    {
        $this->keepReadingOnTheDaysBefore(6);

        $this->assertQueryCountAtMost(
            fn () => $this->eventRaisedBy(HabitEntryCreatedEvent::class, fn () => $this->tickReading()),
            fn (EventInterface $event) => $this->handle($event),
            // Its planning, its days since the planning started, one INSERT — whatever the run.
            max: 3,
        );
    }

    private function handler(): EarnHabitExperienceEventHandler
    {
        return self::getContainer()->get(EarnHabitExperienceEventHandler::class);
    }

    private function tickReading(): void
    {
        self::getContainer()->get(CompleteHabitUseCase::class)->execute($this->currentUser($this->idOf($this->alice)), $this->habitId(HabitFixtures::READING));
    }

    private function untickReading(): void
    {
        self::getContainer()->get(UncompleteHabitUseCase::class)->execute($this->currentUser($this->idOf($this->alice)), $this->habitId(HabitFixtures::READING));
    }

    /**
     * Reading planned every day from `$days` days ago — as taking it on then would have — and kept on
     * each of them before today, without the handlers: no gain for them.
     */
    private function keepReadingOnTheDaysBefore(int $days): void
    {
        $clock = self::getContainer()->get(DayClockContractGateway::class);
        $subscription = $this->getReference(HabitSubscriptionFixtures::ALICE_READING, HabitSubscriptionDataModel::class);
        self::getContainer()->get(HabitPlanningEntryPersisterGateway::class)->create(
            self::getContainer()->get(HabitPlanningEntryDataModelFactory::class)->buildEveryDay($subscription, $clock->today()->modify(sprintf('-%d days', $days))),
        );

        for ($offset = $days; $offset >= 1; --$offset) {
            $entry = new HabitEntryDataModel();
            $entry->subscription = $subscription;
            $entry->day = $clock->today()->modify(sprintf('-%d days', $offset));
            $entry->isCompleted = true;
            $entry->source = HabitSourceRegistry::MANUAL;
            $entry->completedAt = $clock->now();
            self::getContainer()->get(HabitEntryPersisterGateway::class)->create($entry);
        }
        $this->forgetRaisedEvents();
    }

    /** @return array<string, int> */
    private function experience(): array
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ExperienceGainProviderGateway::class)->sumByStatForOwner($this->currentUser($this->idOf($this->alice)));
    }
}
