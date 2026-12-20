<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Validator\Library\AcquireReadingValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\AcquireReadingUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class AcquireReadingUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private AcquireReadingUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(AcquireReadingUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testTheBookWantedIsHadAndToRead(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_WISHLIST)));

        self::assertSame([ReadingStatusRegistry::TO_READ, null], [$output->status, $output->startedAt]);
        self::assertSame(ReadingStatusRegistry::TO_READ, $this->reread($output->id)?->status);

        // Having it earns nothing.
        $event = $this->assertEventRaised(ReadingUpdatedEvent::class);
        self::assertFalse($event->ends);
        self::assertFalse($event->takesBack);
    }

    public function testAReadingToReadAlreadyIsLeftAsItIs(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_TO_READ)));

        self::assertSame(ReadingStatusRegistry::TO_READ, $output->status);
        $this->assertNoEventRaised();
    }

    public function testItRefusesAReadingStarted(): void
    {
        try {
            $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READING));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(AcquireReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]], $exception->violations);
        }
    }

    public function testItRefusesAnotherAccountsReading(): void
    {
        try {
            $this->useCase->execute($this->admin(), $this->readingId(ReadingFixtures::ALICE_WISHLIST));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }

        self::assertSame(ReadingStatusRegistry::WISHLIST, $this->reread($this->readingId(ReadingFixtures::ALICE_WISHLIST))?->status);
    }

    public function testItAnswersAnUnknownReadingAsNotFound(): void
    {
        $this->expectException(DataModelNotFoundException::class);

        $this->useCase->execute($this->alice(), 999999);
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_WISHLIST);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $readingId));
    }
}
