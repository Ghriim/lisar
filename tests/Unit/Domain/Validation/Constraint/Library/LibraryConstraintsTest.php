<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Constraint\Library\CurrentPageInBookConstraint;
use App\Domain\Validation\Constraint\Library\EditionFitsReadingsConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;
use App\Domain\Validation\Constraint\Library\NotLastReadingConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Constraint\Library\StoppingPageInBookConstraint;
use App\Tests\CurrentUserTrait;
use PHPUnit\Framework\TestCase;

final class LibraryConstraintsTest extends TestCase
{
    use CurrentUserTrait;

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
        $reading->currentPage = 250;
        $edition = new EditionDataModel();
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

        self::assertSame([], CurrentPageInBookConstraint::validate(0, $edition));
        self::assertSame([], CurrentPageInBookConstraint::validate(300, $edition));
        self::assertSame([], CurrentPageInBookConstraint::validate(null, $edition));
        self::assertSame(
            ['currentPage' => [CurrentPageInBookConstraint::CURRENT_PAGE_BEYOND_BOOK]],
            CurrentPageInBookConstraint::validate(301, $edition),
        );
    }

    /** Stopping on the last page is having read it. */
    public function testAStoppingPageComesBeforeTheLastPage(): void
    {
        $edition = $this->readingOf($this->anyCurrentUser(), pageCount: 300)->userBook->edition;

        self::assertSame([], StoppingPageInBookConstraint::validate(299, $edition));
        self::assertSame([], StoppingPageInBookConstraint::validate(null, $edition));
        self::assertSame(
            ['stoppedAtPage' => [StoppingPageInBookConstraint::STOPPED_AT_PAGE_BEYOND_BOOK]],
            StoppingPageInBookConstraint::validate(300, $edition),
        );
    }
}
