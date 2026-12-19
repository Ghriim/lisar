<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\DTO\Input\Library\AbandonReadingDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Constraint\Library\StoppingPositionInEditionConstraint;
use App\Domain\Validation\Validator\Library\AbandonReadingValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\AbandonReadingUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class AbandonReadingUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private AbandonReadingUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(AbandonReadingUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItGivesAReadingUpAtAPage(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READING), new AbandonReadingDataInput(300)));

        self::assertSame([ReadingStatusRegistry::ABANDONED, 300, 300, 3000], [$output->status, $output->stoppedAtPosition, $output->currentPosition, $output->experience]);
        self::assertNotNull($output->endedAt);
        $reread = $this->reread($output->id);
        self::assertSame([ReadingStatusRegistry::ABANDONED, 300], [$reread?->status, $reread?->stoppedAtPosition]);

        $event = $this->assertEventRaised(ReadingUpdatedEvent::class);
        self::assertTrue($event->ends);
        self::assertFalse($event->takesBack);
    }

    /** Correcting the stopping page: what it earned goes back, and it earns by the new page. */
    public function testItCorrectsTheStoppingPageOfAnAbandonedReading(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_ABANDONED), new AbandonReadingDataInput(400)));

        self::assertSame([400, 4000], [$output->stoppedAtPosition, $output->experience]);
        $event = $this->assertEventRaised(ReadingUpdatedEvent::class);
        self::assertTrue($event->ends);
        self::assertTrue($event->takesBack);
    }

    public function testTheSameStoppingPageAgainChangesNothing(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_ABANDONED), new AbandonReadingDataInput(150)));

        self::assertSame('2026-09-02T21:00:00+00:00', $output->endedAt);
        $this->assertNoEventRaised();
    }

    /** « Lu » is reopened first; and stopping on the last page is having read it. */
    public function testItRefusesAReadReadingAndALastPageAtOnce(): void
    {
        try {
            $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READ), new AbandonReadingDataInput(186));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(AbandonReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(
                ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID], 'stoppedAtPosition' => [StoppingPositionInEditionConstraint::STOPPED_AT_POSITION_BEYOND_EDITION]],
                $exception->violations,
            );
        }

        self::assertSame(ReadingStatusRegistry::READ, $this->reread($this->readingId(ReadingFixtures::ALICE_READ))?->status);
    }

    /** In audio the stopping point is a minute, before the edition's last. */
    public function testAnAudioReadingIsGivenUpAtAMinute(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_LISTENING), new AbandonReadingDataInput(375)));

        // Half of 750 minutes: half of 80 % of 416 pages × 10.
        self::assertSame([ReadingStatusRegistry::ABANDONED, 375, 1664], [$output->status, $output->stoppedAtPosition, $output->experience]);
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READING);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $readingId, new AbandonReadingDataInput(10)));
    }
}
