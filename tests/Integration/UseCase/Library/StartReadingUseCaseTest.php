<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Validator\Library\StartReadingValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\StartReadingUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class StartReadingUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private StartReadingUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(StartReadingUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItStartsAReadingToRead(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_TO_READ)));

        self::assertSame(ReadingStatusRegistry::READING, $output->status);
        self::assertNotNull($output->startedAt);
        $reread = $this->reread($output->id);
        self::assertSame(ReadingStatusRegistry::READING, $reread?->status);
        self::assertNotNull($reread->startedAt);

        // Starting earns nothing.
        $event = $this->assertEventRaised(ReadingUpdatedEvent::class);
        self::assertFalse($event->ends);
        self::assertFalse($event->takesBack);
    }

    /** A book wanted is had, then: started straight away. */
    public function testItStartsAReadingWanted(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_WISHLIST)));

        self::assertSame(ReadingStatusRegistry::READING, $output->status);
        self::assertNotNull($output->startedAt);
        self::assertSame(ReadingStatusRegistry::READING, $this->reread($output->id)?->status);
    }

    public function testAReadingStartedAlreadyIsLeftAsItIs(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READING)));

        self::assertSame('2026-11-20T21:00:00+00:00', $output->startedAt);
        $this->assertNoEventRaised();
    }

    /** Ended, it is reopened, not started. */
    public function testItRefusesAnEndedReading(): void
    {
        try {
            $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READ));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(StartReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]], $exception->violations);
        }
    }

    public function testItRefusesAnotherAccountsReading(): void
    {
        try {
            $this->useCase->execute($this->admin(), $this->readingId(ReadingFixtures::ALICE_TO_READ));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }

        self::assertSame(ReadingStatusRegistry::TO_READ, $this->reread($this->readingId(ReadingFixtures::ALICE_TO_READ))?->status);
    }

    public function testItAnswersAnUnknownReadingAsNotFound(): void
    {
        $this->expectException(DataModelNotFoundException::class);

        $this->useCase->execute($this->alice(), 999999);
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_TO_READ);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $readingId));
    }
}
