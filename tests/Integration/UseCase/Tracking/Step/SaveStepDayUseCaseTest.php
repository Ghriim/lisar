<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Tracking\Step;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Event\Tracking\StepDayCreatedEvent;
use App\Domain\DTO\Event\Tracking\StepDayUpdatedEvent;
use App\Domain\DTO\Input\Tracking\Step\SaveStepDayDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Provider\Tracking\Step\StepDayProviderGateway;
use App\Domain\Registry\Tracking\Step\StepSourceRegistry;
use App\Fixtures\Tracking\Step\StepDayFixtures;
use App\Fixtures\User\UserFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Tracking\Step\SaveStepDayUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Recording today's step count: one count per day, cumulative, so recording again corrects it,
 * and only the day in progress can be written. The step habits follow the count, on its handler.
 */
final class SaveStepDayUseCaseTest extends KernelTestCase
{
    use StepTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;
    use RecordedEventsTrait;

    private SaveStepDayUseCase $save;
    private UserDataModel $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->save = self::getContainer()->get(SaveStepDayUseCase::class);

        $this->loadFixtures(StepDayFixtures::class);

        $this->alice = $this->getReference(UserFixtures::ALICE, UserDataModel::class);
    }

    public function testItRecordsTodaysCount(): void
    {
        $output = $this->save->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(8432));

        self::assertSame(8432, $output->countInSteps);
        self::assertSame(StepSourceRegistry::MANUAL, $output->source);
        self::assertSame(self::DEFAULT_GOAL_IN_STEPS, $output->goalInSteps);

        $clock = self::getContainer()->get(DayClockContractGateway::class);
        self::assertSame($clock->today()->format('Y-m-d'), $output->day);

        $stepDay = self::getContainer()->get(StepDayProviderGateway::class)
            ->findOneForOwnerAndDay($this->alice, $clock->today());
        self::assertNotNull($stepDay);
        self::assertSame(8432, $stepDay->countInSteps);
    }

    /**
     * One count per day: recording again overwrites the day's total instead of adding to it. This
     * is the whole reason there is a single write route — a cumulative count summed would double.
     */
    public function testRecordingTwiceCorrectsInsteadOfAdding(): void
    {
        $first = $this->save->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(8432));
        $second = $this->save->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(9000));

        self::assertSame(9000, $second->countInSteps);
        self::assertSame($first->day, $second->day);

        // The past day's row and today's, and nothing else: no third row was created.
        self::assertSame(2, $this->countStepDaysOf($this->alice));
    }

    /** The goal is frozen onto the day the moment it is first written. */
    public function testItFreezesTheGoalIntoTheDay(): void
    {
        $this->save->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(8432));

        $clock = self::getContainer()->get(DayClockContractGateway::class);
        $stepDay = self::getContainer()->get(StepDayProviderGateway::class)
            ->findOneForOwnerAndDay($this->alice, $clock->today());
        self::assertNotNull($stepDay);
        self::assertSame(self::DEFAULT_GOAL_IN_STEPS, $stepDay->goalInSteps);
    }

    public function testItRefusesACountOutOfRange(): void
    {
        $this->expectException(ValidationException::class);

        $this->save->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(200001));
    }

    /** Nothing is written when the count is refused. */
    public function testARefusedCountLeavesTheDayEmpty(): void
    {
        try {
            $this->save->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(200001));
        } catch (ValidationException) {
            // The point of the test is what follows.
        }

        $clock = self::getContainer()->get(DayClockContractGateway::class);
        self::assertNull(
            self::getContainer()->get(StepDayProviderGateway::class)
                ->findOneForOwnerAndDay($this->alice, $clock->today()),
        );
    }

    /** The first count of the day creates it, the next ones correct it: each says which. */
    public function testRecordingRaisesTheDaysCreationThenItsCorrections(): void
    {
        $this->save->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(6000));
        self::assertSame(6000, $this->assertEventRaised(StepDayCreatedEvent::class)->stepDay->countInSteps);

        $this->forgetRaisedEvents();
        $this->save->execute($this->currentUser($this->idOf($this->alice)), new SaveStepDayDataInput(4000));
        self::assertSame(4000, $this->assertEventRaised(StepDayUpdatedEvent::class)->stepDay->countInSteps);
        $this->assertNoEventRaised(StepDayCreatedEvent::class);
    }

    /** Correcting today's count: read, then rewritten. */
    public function testCorrectingTodaysCountStaysWithinItsQueryBudget(): void
    {
        $aliceId = $this->idOf($this->alice);
        $this->save->execute($this->currentUser($aliceId), new SaveStepDayDataInput(4000));

        $this->assertQueryCountAtMost(
            fn () => $this->currentUser($aliceId),
            fn (UserDataModel $currentUser) => $this->save->execute($currentUser, new SaveStepDayDataInput(8432)),
        );
    }

    private function countStepDaysOf(UserDataModel $owner): int
    {
        $entityManager = self::getContainer()->get('doctrine.orm.entity_manager');

        return (int) $entityManager->createQuery(
            'SELECT COUNT(stepDay.id) FROM App\Domain\DTO\DataModel\Tracking\StepDayDataModel stepDay'
            .' WHERE stepDay.owner = :owner',
        )->setParameter('owner', $owner)->getSingleScalarResult();
    }
}
