<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\Registry\Library\EditionFormatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Constraint\Library\CurrentPositionInEditionConstraint;
use App\Domain\Validation\Constraint\Library\EditionFitsReadingsConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;
use App\Domain\Validation\Constraint\Library\NotLastReadingConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Constraint\Library\ShelfNameAvailableConstraint;
use App\Domain\Validation\Constraint\Library\ShelvesOfOwnerConstraint;
use App\Domain\Validation\Constraint\Library\StoppingPositionInEditionConstraint;
use App\Tests\CurrentUserTrait;
use PHPUnit\Framework\TestCase;

final class LibraryConstraintsTest extends TestCase
{
    use CurrentUserTrait;

    public function testAShelfNameIsTheOwnersOnce(): void
    {
        $shelf = new ShelfDataModel();
        $shelf->id = 4;
        $taken = ['name' => [ShelfNameAvailableConstraint::SHELF_NAME_ALREADY_USED]];

        self::assertSame([], ShelfNameAvailableConstraint::validate(null));
        self::assertSame($taken, ShelfNameAvailableConstraint::validate($shelf));
        // Renamed, a shelf may keep its own name — and only its own.
        self::assertSame([], ShelfNameAvailableConstraint::validate($shelf, 4));
        self::assertSame($taken, ShelfNameAvailableConstraint::validate($shelf, 5));
    }

    public function testEveryShelfAskedForIsOneOfTheOwners(): void
    {
        $shelf = new ShelfDataModel();
        $unknown = ['shelfIds' => [ShelvesOfOwnerConstraint::SHELF_UNKNOWN]];

        self::assertSame([], ShelvesOfOwnerConstraint::validate([], []));
        self::assertSame([], ShelvesOfOwnerConstraint::validate([4], [$shelf]));
        // An id twice counts once.
        self::assertSame([], ShelvesOfOwnerConstraint::validate([4, 4], [$shelf]));
        // Unknown, or someone else's: not found among the owner's.
        self::assertSame($unknown, ShelvesOfOwnerConstraint::validate([4, 5], [$shelf]));
    }

    public function testABookOfTheCatalogueExists(): void
    {
        self::assertSame([], BookExistsConstraint::validate(new BookDataModel()));
        self::assertSame(['bookId' => [BookExistsConstraint::BOOK_UNKNOWN]], BookExistsConstraint::validate(null));
    }

    public function testABookIsInALibraryOnce(): void
    {
        self::assertSame([], BookNotInLibraryConstraint::validate(null));
        self::assertSame(
            ['bookId' => [BookNotInLibraryConstraint::BOOK_ALREADY_IN_LIBRARY]],
            BookNotInLibraryConstraint::validate($this->readingOf($this->anyCurrentUser())->userBook),
        );
    }

    public function testAnEditionIsOneOfTheBooks(): void
    {
        $edition = $this->readingOf($this->anyCurrentUser())->userBook->edition;
        $otherBook = new BookDataModel();
        $otherBook->id = 2;
        $unknown = ['editionId' => [EditionOfBookConstraint::EDITION_UNKNOWN]];

        self::assertSame([], EditionOfBookConstraint::validate($edition, $edition->book));
        self::assertSame($unknown, EditionOfBookConstraint::validate($edition, $otherBook));
        self::assertSame($unknown, EditionOfBookConstraint::validate(null, $edition->book));
    }

    /** Only a reading « En cours » stands at a page: the ended ones earned by the edition they were read in. */
    public function testAnEditionReachesThePageOfTheReadingEnCours(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READING, 300);
        $reading->currentPosition = 250;
        $edition = new EditionDataModel();
        $edition->format = EditionFormatRegistry::PRINT;
        $edition->pageCount = 250;

        self::assertSame([], EditionFitsReadingsConstraint::validate($edition, $reading->userBook));
        $edition->pageCount = 249;
        self::assertSame(['editionId' => [EditionFitsReadingsConstraint::EDITION_TOO_SHORT]], EditionFitsReadingsConstraint::validate($edition, $reading->userBook));
        $reading->status = ReadingStatusRegistry::READ;
        self::assertSame([], EditionFitsReadingsConstraint::validate($edition, $reading->userBook));
    }

    public function testABookIsReadOneTimeAtOnce(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::TO_READ);
        $stillOpen = ['id' => [NoOtherOpenReadingConstraint::READING_STILL_OPEN]];

        self::assertSame($stillOpen, NoOtherOpenReadingConstraint::validate($reading->userBook, null));
        self::assertSame([], NoOtherOpenReadingConstraint::validate($reading->userBook, $reading));
        $reading->status = ReadingStatusRegistry::ABANDONED;
        self::assertSame([], NoOtherOpenReadingConstraint::validate($reading->userBook, null));
    }

    public function testTheLastReadingOfABookIsNotDeletedAlone(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser());

        self::assertSame(['id' => [NotLastReadingConstraint::LAST_READING]], NotLastReadingConstraint::validate($reading));
        $reading->userBook->readings->add(new ReadingDataModel());
        self::assertSame([], NotLastReadingConstraint::validate($reading));
    }

    public function testAReadingMustStandWhereTheChangeStartsFrom(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::ABANDONED);

        self::assertSame([], ReadingInStatusConstraint::validate($reading, ReadingStatusRegistry::ENDED));
        self::assertSame(
            ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]],
            ReadingInStatusConstraint::validate($reading, ReadingStatusRegistry::OPEN),
        );
    }

    public function testACurrentPageGoesUpToTheLastPage(): void
    {
        $edition = $this->readingOf($this->anyCurrentUser(), pageCount: 300)->userBook->edition;

        self::assertSame([], CurrentPositionInEditionConstraint::validate(0, $edition));
        self::assertSame([], CurrentPositionInEditionConstraint::validate(300, $edition));
        self::assertSame([], CurrentPositionInEditionConstraint::validate(null, $edition));
        self::assertSame(
            ['currentPosition' => [CurrentPositionInEditionConstraint::CURRENT_POSITION_BEYOND_EDITION]],
            CurrentPositionInEditionConstraint::validate(301, $edition),
        );
    }

    /** Stopping on the last page is having read it. */
    public function testAStoppingPageComesBeforeTheLastPage(): void
    {
        $edition = $this->readingOf($this->anyCurrentUser(), pageCount: 300)->userBook->edition;

        self::assertSame([], StoppingPositionInEditionConstraint::validate(299, $edition));
        self::assertSame([], StoppingPositionInEditionConstraint::validate(null, $edition));
        self::assertSame(
            ['stoppedAtPosition' => [StoppingPositionInEditionConstraint::STOPPED_AT_POSITION_BEYOND_EDITION]],
            StoppingPositionInEditionConstraint::validate(300, $edition),
        );
    }

    /** In audio, a position is a minute: up to the last one, a stop before it. */
    public function testAnAudioEditionIsMeasuredInMinutes(): void
    {
        // Its 300 theoretical pages bound nothing.
        $edition = $this->listeningOf($this->anyCurrentUser(), minutes: 600, pages: 300)->edition;

        self::assertSame([], CurrentPositionInEditionConstraint::validate(600, $edition));
        self::assertSame(['currentPosition' => [CurrentPositionInEditionConstraint::CURRENT_POSITION_BEYOND_EDITION]], CurrentPositionInEditionConstraint::validate(601, $edition));
        self::assertSame([], StoppingPositionInEditionConstraint::validate(599, $edition));
        self::assertSame(['stoppedAtPosition' => [StoppingPositionInEditionConstraint::STOPPED_AT_POSITION_BEYOND_EDITION]], StoppingPositionInEditionConstraint::validate(600, $edition));
    }

    /** From paper to audio the position does not carry over: nothing to fit. */
    public function testAnEditionOfAnotherFormatAlwaysFits(): void
    {
        $reading = $this->listeningOf($this->anyCurrentUser(), ReadingStatusRegistry::READING, minutes: 600);
        $reading->currentPosition = 500;
        $print = new EditionDataModel();
        $print->format = EditionFormatRegistry::PRINT;
        $print->pageCount = 300;

        self::assertSame([], EditionFitsReadingsConstraint::validate($print, $reading->userBook));
    }
}
