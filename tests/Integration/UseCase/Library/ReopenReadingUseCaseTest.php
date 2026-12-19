<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;
use App\Domain\Validation\Validator\Library\ReopenReadingValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\ReopenReadingUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ReopenReadingUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private ReopenReadingUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(ReopenReadingUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItReopensAReadReading(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READ)));

        self::assertSame([ReadingStatusRegistry::READING, null, 186], [$output->status, $output->endedAt, $output->currentPosition]);
        $reread = $this->reread($output->id);
        self::assertSame(ReadingStatusRegistry::READING, $reread?->status);
        self::assertNull($reread->endedAt);

        $event = $this->assertEventRaised(ReadingUpdatedEvent::class);
        self::assertFalse($event->ends);
        self::assertTrue($event->takesBack);
    }

    /** Back at the page it stopped at. */
    public function testAnAbandonedReadingResumesWhereItStopped(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_ABANDONED)));

        self::assertSame([ReadingStatusRegistry::READING, 150, null], [$output->status, $output->currentPosition, $output->stoppedAtPosition]);
    }

    public function testAnOpenReadingIsLeftAsItIs(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_TO_READ)));

        self::assertSame(ReadingStatusRegistry::TO_READ, $output->status);
        $this->assertNoEventRaised();
    }

    /** A book is read one time at once: the earlier reading stays ended while the latest is open. */
    public function testItRefusesAReadingWhileAnotherOfTheBookIsOpen(): void
    {
        $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READ));

        try {
            $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READ_BEFORE));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(ReopenReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['id' => [NoOtherOpenReadingConstraint::READING_STILL_OPEN]], $exception->violations);
        }
    }

    public function testItRefusesAnotherAccountsReading(): void
    {
        try {
            $this->useCase->execute($this->admin(), $this->readingId(ReadingFixtures::ALICE_READ));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READ);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $readingId));
    }
}
