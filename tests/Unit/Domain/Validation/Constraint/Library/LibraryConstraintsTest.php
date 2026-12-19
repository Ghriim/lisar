<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Constraint\Library\CurrentPageInBookConstraint;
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

    public function testABookIsRefusedWhileAReadingOfItIsOpen(): void
    {
        self::assertSame([], BookNotInLibraryConstraint::validate(null));
        self::assertSame(
            ['bookId' => [BookNotInLibraryConstraint::BOOK_ALREADY_IN_LIBRARY]],
            BookNotInLibraryConstraint::validate($this->readingOf($this->anyCurrentUser())),
        );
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
        $book = $this->readingOf($this->anyCurrentUser(), pageCount: 300)->book;

        self::assertSame([], CurrentPageInBookConstraint::validate(0, $book));
        self::assertSame([], CurrentPageInBookConstraint::validate(300, $book));
        self::assertSame([], CurrentPageInBookConstraint::validate(null, $book));
        self::assertSame(
            ['currentPage' => [CurrentPageInBookConstraint::CURRENT_PAGE_BEYOND_BOOK]],
            CurrentPageInBookConstraint::validate(301, $book),
        );
    }

    /** Stopping on the last page is having read it. */
    public function testAStoppingPageComesBeforeTheLastPage(): void
    {
        $book = $this->readingOf($this->anyCurrentUser(), pageCount: 300)->book;

        self::assertSame([], StoppingPageInBookConstraint::validate(299, $book));
        self::assertSame([], StoppingPageInBookConstraint::validate(null, $book));
        self::assertSame(
            ['stoppedAtPage' => [StoppingPageInBookConstraint::STOPPED_AT_PAGE_BEYOND_BOOK]],
            StoppingPageInBookConstraint::validate(300, $book),
        );
    }
}
