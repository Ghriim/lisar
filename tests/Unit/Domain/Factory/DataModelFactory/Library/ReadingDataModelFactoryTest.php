<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\DataModelFactory\Library;

use App\Domain\Factory\DataModelFactory\Library\BookDataModelFactory;
use App\Domain\Factory\DataModelFactory\Library\ReadingDataModelFactory;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Tests\CurrentUserTrait;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ReadingDataModelFactoryTest extends TestCase
{
    use CurrentUserTrait;

    public function testABookIsBuiltAsGiven(): void
    {
        $book = (new BookDataModelFactory())->build('Dune', 'Frank Herbert', 712, 'https://covers.example/dune.jpg');

        self::assertSame(['Dune', 'Frank Herbert', 712, 'https://covers.example/dune.jpg'], [$book->title, $book->author, $book->pageCount, $book->coverUrl]);
    }

    public function testAReadingAddedEnCoursIsStartedThen(): void
    {
        $now = new DateTimeImmutable('2026-12-19 10:00:00');
        $book = (new BookDataModelFactory())->build('Dune', 'Frank Herbert', 712);

        $reading = (new ReadingDataModelFactory())->build($this->anyCurrentUser(), $book, ReadingStatusRegistry::READING, $now);

        self::assertSame([ReadingStatusRegistry::READING, $now, null, null, null], [$reading->status, $reading->startedAt, $reading->endedAt, $reading->currentPage, $reading->stoppedAtPage]);
        self::assertSame($book, $reading->book);
    }

    public function testAReadingAddedToReadIsNotStarted(): void
    {
        $book = (new BookDataModelFactory())->build('Dune', 'Frank Herbert', 712);

        $reading = (new ReadingDataModelFactory())->build($this->anyCurrentUser(), $book, ReadingStatusRegistry::TO_READ, new DateTimeImmutable());

        self::assertNull($reading->startedAt);
    }
}
