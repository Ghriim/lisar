<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\DTO\Event\Library\UserBookCreatedEvent;
use App\Domain\DTO\Input\Library\CreateUserBookDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Validator\Library\CreateUserBookValidator;
use App\Fixtures\Library\BookFixtures;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\CreateUserBookUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CreateUserBookUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private CreateUserBookUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(CreateUserBookUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItAddsABookWithAFirstReadingEnCoursInTheEditionChosenStartedNow(): void
    {
        $output = $this->useCase->execute($this->admin(), new CreateUserBookDataInput(
            $this->bookId(BookFixtures::DUNE),
            $this->editionId(BookFixtures::DUNE_POCKET),
            ReadingStatusRegistry::READING,
        ));

        // Dune is in Alice's library already: that bars nobody else.
        self::assertSame('Dune', $output->book->title);
        $reading = $this->latestReading($output);
        self::assertSame([$this->editionId(BookFixtures::DUNE_POCKET), ReadingStatusRegistry::READING, 9280 + 100], [$reading->editionId, $reading->status, $reading->experience]);
        self::assertNotNull($reading->startedAt);

        $reread = $this->rereadUserBook($output->id);
        self::assertSame([$this->admin()->id, 1], [$reread?->owner->id, $reread?->readings->count()]);
        // Created open: nothing earned. Unrated, it moves no community rating — the handler's to see.
        $this->assertNoEventRaised(ReadingUpdatedEvent::class);
        self::assertSame($output->id, $this->assertEventRaised(UserBookCreatedEvent::class)->userBook->id);
    }

    public function testItAddsABookToReadNotStarted(): void
    {
        $output = $this->useCase->execute($this->alice(), new CreateUserBookDataInput(
            $this->bookId(BookFixtures::CLEAN_CODE),
            $this->editionId(BookFixtures::CLEAN_CODE_PEARSON),
            ReadingStatusRegistry::TO_READ,
        ));

        self::assertSame([ReadingStatusRegistry::TO_READ, null], [$this->latestReading($output)->status, $this->latestReading($output)->startedAt]);
        self::assertSame([null, null], [$output->rating, $output->review]);
    }

    /** Wanted, not had yet: in the edition aimed at, nothing started. */
    public function testItAddsABookWanted(): void
    {
        $output = $this->useCase->execute($this->alice(), new CreateUserBookDataInput(
            $this->bookId(BookFixtures::CLEAN_CODE),
            $this->editionId(BookFixtures::CLEAN_CODE_PEARSON),
            ReadingStatusRegistry::WISHLIST,
        ));

        self::assertSame([ReadingStatusRegistry::WISHLIST, null], [$this->latestReading($output)->status, $this->latestReading($output)->startedAt]);
        self::assertSame(ReadingStatusRegistry::WISHLIST, $this->reread($this->latestReading($output)->id)?->status);
    }

    /** Read before or not, a book is in the library once: it is read again from its own window. */
    public function testItRefusesABookAlreadyInTheLibrary(): void
    {
        $this->assertRefused(
            ['bookId' => [BookNotInLibraryConstraint::BOOK_ALREADY_IN_LIBRARY]],
            new CreateUserBookDataInput($this->bookId(BookFixtures::THE_STRANGER), $this->editionId(BookFixtures::THE_STRANGER_FOLIO), ReadingStatusRegistry::READING),
        );
    }

    /** Someone else's library is theirs: it bars nothing. */
    public function testAnotherAccountsLibraryBarsNothing(): void
    {
        $output = $this->useCase->execute($this->alice(), new CreateUserBookDataInput(
            $this->bookId(BookFixtures::THE_LITTLE_PRINCE),
            $this->editionId(BookFixtures::THE_LITTLE_PRINCE_FOLIO),
            ReadingStatusRegistry::TO_READ,
        ));

        self::assertSame('Le Petit Prince', $output->book->title);
    }

    public function testItRefusesAnUnknownBook(): void
    {
        $this->assertRefused(['bookId' => [BookExistsConstraint::BOOK_UNKNOWN]], new CreateUserBookDataInput(999999, $this->editionId(BookFixtures::CLEAN_CODE_PEARSON), ReadingStatusRegistry::TO_READ));
    }

    public function testItRefusesAnEditionOfAnotherBook(): void
    {
        $this->assertRefused(
            ['editionId' => [EditionOfBookConstraint::EDITION_UNKNOWN]],
            new CreateUserBookDataInput($this->bookId(BookFixtures::CLEAN_CODE), $this->editionId(BookFixtures::DUNE_POCKET), ReadingStatusRegistry::TO_READ),
        );
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $bookId = $this->bookId(BookFixtures::CLEAN_CODE);
        $editionId = $this->editionId(BookFixtures::CLEAN_CODE_PEARSON);

        $this->assertQueryCountAtMost(
            fn () => $this->alice(),
            fn ($currentUser) => $this->useCase->execute($currentUser, new CreateUserBookDataInput($bookId, $editionId, ReadingStatusRegistry::TO_READ)),
        );
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(array $violations, CreateUserBookDataInput $input): void
    {
        try {
            $this->useCase->execute($this->alice(), $input);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(CreateUserBookValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        }
    }
}
