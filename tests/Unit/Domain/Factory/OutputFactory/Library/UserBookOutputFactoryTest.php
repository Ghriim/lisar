<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\OutputFactory\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\Evaluator\Gamification\ReadingXpEvaluator;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Factory\DataModelFactory\Library\BookDataModelFactory;
use App\Domain\Factory\DataModelFactory\Library\ShelfDataModelFactory;
use App\Domain\Factory\OutputFactory\Library\BookOutputFactory;
use App\Domain\Factory\OutputFactory\Library\ReadingOutputFactory;
use App\Domain\Factory\OutputFactory\Library\ShelfOutputFactory;
use App\Domain\Factory\OutputFactory\Library\UserBookOutputFactory;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Infrastructure\Clock\DayClock;
use App\Tests\CurrentUserTrait;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class UserBookOutputFactoryTest extends TestCase
{
    use CurrentUserTrait;

    public function testItCarriesTheBookItsEditionsWhatThePersonSaysAndTheReadingsLatestFirst(): void
    {
        $abandoned = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::ABANDONED, 300);
        $abandoned->id = 4;
        $abandoned->currentPosition = 120;
        $abandoned->stoppedAtPosition = 120;
        $abandoned->startedAt = new DateTimeImmutable('2026-11-01 20:00:00');
        $abandoned->endedAt = new DateTimeImmutable('2026-11-20 21:00:00');
        $abandoned->createdAt = new DateTimeImmutable('2026-10-30 08:00:00');
        $userBook = $abandoned->userBook;
        $userBook->id = 3;
        $userBook->rating = 7;
        $userBook->review = 'Long, mais.';
        $abandoned->edition->isbn = '9782221030101';
        $abandoned->edition->coverUrl = 'https://covers.example/dune.jpg';
        $abandoned->edition->publisher = (new BookDataModelFactory())->buildPublisher('Robert Laffont');
        $userBook->book->authors->add((new BookDataModelFactory())->build('Dune', [(new BookDataModelFactory())->buildAuthor('Frank Herbert')])->authors->first() ?: self::fail('No author.'));
        // Added after the abandoned one, but listed first: the latest.
        $again = new ReadingDataModel();
        $again->id = 9;
        $again->userBook = $userBook;
        $again->edition = $abandoned->edition;
        $again->status = ReadingStatusRegistry::TO_READ;
        $userBook->readings->add($again);

        $output = $this->factory()->buildMany([$userBook])[0];

        self::assertSame([3, 7, 'Long, mais.'], [$output->id, $output->rating, $output->review]);
        self::assertSame([], $output->shelves);
        self::assertSame(['Dune', ['Frank Herbert'], 1], [$output->book->title, array_map(static fn ($author): string => $author->name, $output->book->authors), count($output->book->editions)]);
        self::assertSame(
            [1, 'print', 'Robert Laffont', '9782221030101', 300, null, 'https://covers.example/dune.jpg'],
            [$output->book->editions[0]->id, $output->book->editions[0]->format, $output->book->editions[0]->publisher?->name, $output->book->editions[0]->isbn, $output->book->editions[0]->pageCount, $output->book->editions[0]->durationMinutes, $output->book->editions[0]->coverUrl],
        );
        self::assertSame([9, 4], array_map(static fn ($reading): int => $reading->id, $output->readings));
        $reading = $output->readings[1];
        self::assertSame(
            [1, ReadingStatusRegistry::ABANDONED, 120, 120, '2026-11-01T20:00:00+00:00', '2026-11-20T21:00:00+00:00', 1200, '2026-10-30T08:00:00+00:00', null],
            [$reading->editionId, $reading->status, $reading->currentPosition, $reading->stoppedAtPosition, $reading->startedAt, $reading->endedAt, $reading->experience, $reading->createdAt, $reading->updatedAt],
        );
    }

    public function testItCarriesTheShelvesTheBookIsOn(): void
    {
        $userBook = $this->readingOf($this->anyCurrentUser())->userBook;
        $shelf = (new ShelfDataModelFactory())->build($userBook->owner, 'Classiques');
        $shelf->id = 5;
        $userBook->shelves->add($shelf);

        $output = $this->factory()->buildOne($userBook);

        self::assertSame([[5, 'Classiques']], array_map(static fn ($one): array => [$one->id, $one->name], $output->shelves));
    }

    public function testItCarriesTheBooksGenresSeriesAndTheEditionsCollection(): void
    {
        $factory = new BookDataModelFactory();
        $book = $factory->build('Dune', [], $factory->buildGenre('Science-fiction'), [$factory->buildGenre('Aventure')], $factory->buildSeries('Le Cycle de Dune'), 1);
        $edition = $factory->buildPrintEdition($book, $publisher = $factory->buildPublisher('Pocket'), null, 928, null, $factory->buildCollection($publisher, 'Science-fiction'), 5817);

        $output = (new BookOutputFactory())->buildOne($book);

        self::assertSame(
            ['Science-fiction', ['Aventure'], 'Le Cycle de Dune', 1],
            [$output->primaryGenre?->name, array_map(static fn ($genre): string => $genre->name, $output->secondaryGenres), $output->series?->name, $output->seriesNumber],
        );
        self::assertSame(['Science-fiction', 5817], [$output->editions[0]->collection?->name, $output->editions[0]->collectionNumber]);
        self::assertSame($edition->collectionNumber, (new BookOutputFactory())->buildEdition($edition)->collectionNumber);
    }

    public function testABookWithNoGenreNorSeriesCarriesNone(): void
    {
        $factory = new BookDataModelFactory();
        $book = $factory->build('Le Bruit des pages', []);
        $factory->buildPrintEdition($book, null, null, 200);

        $output = (new BookOutputFactory())->buildOne($book);

        self::assertSame([null, [], null, null], [$output->primaryGenre, $output->secondaryGenres, $output->series, $output->seriesNumber]);
        self::assertSame([null, null], [$output->editions[0]->collection, $output->editions[0]->collectionNumber]);
    }

    public function testThePaginatedCatalogueCarriesItsEnvelope(): void
    {
        $book = $this->readingOf($this->anyCurrentUser())->userBook->book;

        $page = (new BookOutputFactory())->buildPaginated([$book], 31, 2, 10);

        self::assertSame([1, 31, 2, 10], [count($page->items), $page->total, $page->page, $page->perPage]);
        self::assertSame(['Dune', 300], [$page->items[0]->title, $page->items[0]->editions[0]->pageCount]);
    }

    private function factory(): UserBookOutputFactory
    {
        $clock = new DayClock(new MockClock(new DateTimeImmutable('2026-12-19T10:00:00+00:00')), 'Europe/Paris');

        return new UserBookOutputFactory(new BookOutputFactory(), new ReadingOutputFactory(new ReadingXpEvaluator(new ExperienceGainDataModelFactory(), $clock)), new ShelfOutputFactory());
    }
}
