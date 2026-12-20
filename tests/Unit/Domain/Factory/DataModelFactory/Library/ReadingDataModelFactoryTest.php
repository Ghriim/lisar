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

    public function testABookKeepsItsAuthorsInTheCoversOrderAndItsEditions(): void
    {
        $factory = new BookDataModelFactory();
        $pratchett = $factory->buildAuthor('Terry Pratchett');
        $gaiman = $factory->buildAuthor('Neil Gaiman');

        $book = $factory->build('De bons présages', [$pratchett, $gaiman]);
        $edition = $factory->buildPrintEdition($book, $factory->buildPublisher('J\'ai lu'), '9782290315103', 416, 'https://covers.example/omens.jpg');
        $audio = $factory->buildAudioEdition($book, null, 'B0LISAR002', null, 750, 416, [$factory->buildNarrator('Inès Ondes'), $factory->buildNarrator('Marc Timbre')]);

        self::assertSame('De bons présages', $book->title);
        self::assertSame(
            [['Terry Pratchett', 0], ['Neil Gaiman', 1]],
            array_map(static fn ($bookAuthor): array => [$bookAuthor->author->name, $bookAuthor->position], $book->authors->toArray()),
        );
        self::assertSame([$edition, $audio], $book->editions->toArray());
        self::assertSame(['print', 'J\'ai lu', '9782290315103', 416, null, 'https://covers.example/omens.jpg'], [$edition->format, $edition->publisher?->name, $edition->isbn, $edition->pageCount, $edition->durationMinutes, $edition->coverUrl]);
        self::assertSame(['audio', 'B0LISAR002', 416, 750], [$audio->format, $audio->asin, $audio->pageCount, $audio->durationMinutes]);
        self::assertSame(
            [['Inès Ondes', 0], ['Marc Timbre', 1]],
            array_map(static fn ($editionNarrator): array => [$editionNarrator->narrator->name, $editionNarrator->position], $audio->narrators->toArray()),
        );
    }

    public function testABookAddedEnCoursHasItsFirstReadingStartedThen(): void
    {
        $now = new DateTimeImmutable('2026-12-19 10:00:00');
        $edition = $this->readingOf($this->anyCurrentUser())->edition;

        $userBook = (new ReadingDataModelFactory())->buildUserBook($this->anyCurrentUser(), $edition->book, $edition, ReadingStatusRegistry::READING, $now);

        self::assertSame([$edition->book, null, null], [$userBook->book, $userBook->rating, $userBook->review]);
        self::assertCount(1, $userBook->readings);
        $reading = $userBook->readings->first() ?: self::fail('No reading.');
        self::assertSame($edition, $reading->edition);
        self::assertSame([$userBook, ReadingStatusRegistry::READING, $now, null, null, null], [$reading->userBook, $reading->status, $reading->startedAt, $reading->endedAt, $reading->currentPosition, $reading->stoppedAtPosition]);
    }

    public function testAReadingToReadIsNotStartedAndJoinsTheOthers(): void
    {
        $read = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ);
        $userBook = $read->userBook;

        $reading = (new ReadingDataModelFactory())->build($userBook, $read->edition, ReadingStatusRegistry::TO_READ, new DateTimeImmutable());

        self::assertSame([null, $read->edition], [$reading->startedAt, $reading->edition]);
        self::assertCount(2, $userBook->readings);
    }
}
