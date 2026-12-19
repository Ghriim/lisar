<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\DTO\Input\Library\UpdateReadingPositionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Library\CurrentPositionInEditionConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Validator\Library\UpdateReadingPositionValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\UpdateReadingPositionUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UpdateReadingPositionUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private UpdateReadingPositionUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(UpdateReadingPositionUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItMovesThePage(): void
    {
        $output = $this->latestReading($this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READING), new UpdateReadingPositionDataInput(250)));

        self::assertSame(250, $output->currentPosition);
        self::assertSame(250, $this->reread($output->id)?->currentPosition);

        // The page earns nothing.
        $event = $this->assertEventRaised(ReadingUpdatedEvent::class);
        self::assertFalse($event->ends);
        self::assertFalse($event->takesBack);
    }

    public function testItRefusesAReadingNotStartedAndAPageBeyondTheBookAtOnce(): void
    {
        try {
            $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_TO_READ), new UpdateReadingPositionDataInput(513));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateReadingPositionValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(
                ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID], 'currentPosition' => [CurrentPositionInEditionConstraint::CURRENT_POSITION_BEYOND_EDITION]],
                $exception->violations,
            );
        }
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READING);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $readingId, new UpdateReadingPositionDataInput(10)));
    }
}
