<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Validator\Library\FinishReadingValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\FinishReadingUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FinishReadingUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private FinishReadingUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(FinishReadingUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItFinishesAReadingEveryPageRead(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READING)));

        self::assertSame([ReadingStatusRegistry::READ, 712], [$output->status, $output->currentPosition]);
        self::assertNotNull($output->endedAt);
        $reread = $this->reread($output->id);
        self::assertSame(ReadingStatusRegistry::READ, $reread?->status);
        self::assertNotNull($reread->endedAt);

        $event = $this->assertEventRaised(ReadingUpdatedEvent::class);
        self::assertTrue($event->ends);
        self::assertFalse($event->takesBack);
    }

    /** « À lire » can be finished straight away: it was never said to be started. */
    public function testAReadingToReadIsFinishedStraightAway(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_TO_READ)));

        self::assertSame(ReadingStatusRegistry::READ, $output->status);
        self::assertNull($output->startedAt);
    }

    public function testAReadingReadAlreadyIsLeftAsItIs(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READ)));

        self::assertSame('2026-10-05T22:30:00+00:00', $output->endedAt);
        $this->assertNoEventRaised();
    }

    /** A book wanted is had first. */
    public function testItRefusesAReadingWanted(): void
    {
        try {
            $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_WISHLIST));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]], $exception->violations);
        }
    }

    public function testItRefusesAnAbandonedReading(): void
    {
        try {
            $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_ABANDONED));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(FinishReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]], $exception->violations);
        }
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READING);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $readingId));
    }
}
