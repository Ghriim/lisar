<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\DTO\Input\Library\UpdateReadingEditionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Validator\Library\UpdateReadingEditionValidator;
use App\Fixtures\Library\BookFixtures;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\UpdateReadingEditionUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Changing the edition an open reading is read in. */
final class UpdateReadingEditionUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private UpdateReadingEditionUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(UpdateReadingEditionUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    /** From one print edition to another, the reading « En cours » stays at its page, and would earn by the new one. */
    public function testItMovesAReadingToAnotherEditionOfTheSameFormat(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READING);
        $pocket = $this->editionId(BookFixtures::DUNE_POCKET);

        $output = $this->latestReading($this->useCase->execute($this->alice(), $readingId, new UpdateReadingEditionDataInput($pocket)));

        // 928 pages: 9 280 + 100.
        self::assertSame([$pocket, 120, 9380], [$output->editionId, $output->currentPosition, $output->experience]);
        $reread = $this->reread($readingId);
        self::assertSame([$pocket, 120], [$reread?->edition->id, $reread?->currentPosition]);

        // Nothing earned moves: the reading is still open.
        $event = $this->assertEventRaised(ReadingUpdatedEvent::class);
        self::assertFalse($event->ends);
        self::assertFalse($event->takesBack);
    }

    /** From audio to paper, the position is unsaid again: minutes are not pages. */
    public function testItForgetsThePositionAcrossFormats(): void
    {
        $output = $this->latestReading($this->useCase->execute(
            $this->alice(),
            $this->readingId(ReadingFixtures::ALICE_LISTENING),
            new UpdateReadingEditionDataInput($this->editionId(BookFixtures::GOOD_OMENS_JAI_LU)),
        ));

        self::assertSame([$this->editionId(BookFixtures::GOOD_OMENS_JAI_LU), null, 4160 + 100], [$output->editionId, $output->currentPosition, $output->experience]);
    }

    /** An ended reading keeps the edition it earned by. */
    public function testItRefusesAnEndedReading(): void
    {
        $this->assertRefused(
            ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]],
            fn () => $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READ), new UpdateReadingEditionDataInput($this->editionId(BookFixtures::THE_STRANGER_BLANCHE))),
        );
    }

    public function testItRefusesAnEditionOfAnotherBook(): void
    {
        $this->assertRefused(
            ['editionId' => [EditionOfBookConstraint::EDITION_UNKNOWN]],
            fn () => $this->useCase->execute($this->alice(), $this->readingId(ReadingFixtures::ALICE_READING), new UpdateReadingEditionDataInput($this->editionId(BookFixtures::CLEAN_CODE_PEARSON))),
        );
    }

    public function testItRefusesAnotherAccountsReading(): void
    {
        $this->assertRefused(
            ['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]],
            fn () => $this->useCase->execute($this->admin(), $this->readingId(ReadingFixtures::ALICE_READING), new UpdateReadingEditionDataInput($this->editionId(BookFixtures::DUNE_POCKET))),
        );
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READING);
        $editionId = $this->editionId(BookFixtures::DUNE_POCKET);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $readingId, new UpdateReadingEditionDataInput($editionId)));
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(array $violations, callable $execute): void
    {
        try {
            $execute();
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateReadingEditionValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        }
    }
}
