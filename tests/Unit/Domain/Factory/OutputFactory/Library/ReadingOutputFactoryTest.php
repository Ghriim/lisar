<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\OutputFactory\Library;

use App\Domain\Evaluator\Gamification\ReadingXpEvaluator;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Factory\OutputFactory\Library\BookOutputFactory;
use App\Domain\Factory\OutputFactory\Library\ReadingOutputFactory;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Infrastructure\Clock\DayClock;
use App\Tests\CurrentUserTrait;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class ReadingOutputFactoryTest extends TestCase
{
    use CurrentUserTrait;

    public function testItCarriesEveryFieldAndWhatTheReadingEarned(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::ABANDONED, 300);
        $reading->id = 4;
        $reading->book->id = 7;
        $reading->book->coverUrl = 'https://covers.example/dune.jpg';
        $reading->currentPage = 120;
        $reading->stoppedAtPage = 120;
        $reading->startedAt = new DateTimeImmutable('2026-11-01 20:00:00');
        $reading->endedAt = new DateTimeImmutable('2026-11-20 21:00:00');
        $reading->createdAt = new DateTimeImmutable('2026-10-30 08:00:00');

        $outputs = $this->factory()->buildMany([$reading]);

        self::assertCount(1, $outputs);
        $output = $outputs[0];
        self::assertSame(
            [4, ReadingStatusRegistry::ABANDONED, 120, 120, '2026-11-01T20:00:00+00:00', '2026-11-20T21:00:00+00:00', 1200, '2026-10-30T08:00:00+00:00', null],
            [$output->id, $output->status, $output->currentPage, $output->stoppedAtPage, $output->startedAt, $output->endedAt, $output->experience, $output->createdAt, $output->updatedAt],
        );
        self::assertSame(
            [7, 'Dune', 'Frank Herbert', 300, 'https://covers.example/dune.jpg'],
            [$output->book->id, $output->book->title, $output->book->author, $output->book->pageCount, $output->book->coverUrl],
        );
    }

    public function testThePaginatedCatalogueCarriesItsEnvelope(): void
    {
        $book = $this->readingOf($this->anyCurrentUser())->book;
        $book->id = 1;

        $page = (new BookOutputFactory())->buildPaginated([$book], 31, 2, 10);

        self::assertSame([1, 31, 2, 10], [count($page->items), $page->total, $page->page, $page->perPage]);
        self::assertSame('Dune', $page->items[0]->title);
    }

    private function factory(): ReadingOutputFactory
    {
        $clock = new DayClock(new MockClock(new DateTimeImmutable('2026-12-19T10:00:00+00:00')), 'Europe/Paris');

        return new ReadingOutputFactory(new BookOutputFactory(), new ReadingXpEvaluator(new ExperienceGainDataModelFactory(), $clock));
    }
}
