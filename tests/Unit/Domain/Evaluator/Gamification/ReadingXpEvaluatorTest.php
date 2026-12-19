<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Evaluator\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\Evaluator\Gamification\ReadingXpEvaluator;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Library\EditionFormatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Infrastructure\Clock\DayClock;
use App\Tests\CurrentUserTrait;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/** 10 per page read to Intelligence; read to the end, 100 to Volonté as well. */
final class ReadingXpEvaluatorTest extends TestCase
{
    use CurrentUserTrait;

    private const string NOW = '2026-12-19T10:00:00+00:00';

    private ReadingXpEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $clock = new DayClock(new MockClock(new DateTimeImmutable(self::NOW)), 'Europe/Paris');
        $this->evaluator = new ReadingXpEvaluator(new ExperienceGainDataModelFactory(), $clock);
    }

    public function testAReadBookEarnsEveryPageAndTheFinishingBonus(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ, pageCount: 300);
        $reading->endedAt = new DateTimeImmutable('2026-12-01T21:00:00+00:00');

        $gains = $this->evaluator->evaluate($reading);

        self::assertSame([StatRegistry::INTELLIGENCE => 3000, StatRegistry::WILLPOWER => 100], $this->byStat($gains));
        foreach ($gains as $gain) {
            self::assertSame($reading, $gain->reading);
            self::assertSame($reading->userBook->owner, $gain->owner);
            self::assertEquals($reading->endedAt, $gain->earnedAt);
        }
    }

    /** Read in the 186-page edition, then the person owns the 160-page one: it earned by the one it was read in. */
    public function testAReadBookEarnsByTheEditionItWasReadIn(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ, pageCount: 186);
        $shorter = new EditionDataModel();
        $shorter->format = EditionFormatRegistry::PRINT;
        $shorter->pageCount = 160;
        $reading->userBook->edition = $shorter;

        self::assertSame([StatRegistry::INTELLIGENCE => 1860, StatRegistry::WILLPOWER => 100], $this->byStat($this->evaluator->evaluate($reading)));
    }

    /** 80 % of its theoretical pages, however long the narration. */
    public function testAnAudioBookHeardEarnsEightyPercentOfItsPages(): void
    {
        $reading = $this->listeningOf($this->anyCurrentUser(), ReadingStatusRegistry::READ, minutes: 1262, pages: 712);

        self::assertSame([StatRegistry::INTELLIGENCE => 5696, StatRegistry::WILLPOWER => 100], $this->byStat($this->evaluator->evaluate($reading)));
    }

    /** No pages to go by: 4 per minute. */
    public function testAnAudioBookWithNoPagesEarnsByTheMinute(): void
    {
        $reading = $this->listeningOf($this->anyCurrentUser(), ReadingStatusRegistry::READ, minutes: 300, pages: null);

        self::assertSame([StatRegistry::INTELLIGENCE => 1200, StatRegistry::WILLPOWER => 100], $this->byStat($this->evaluator->evaluate($reading)));
    }

    /** Given up at 3 hours of 10: 30 % of the whole, no bonus. */
    public function testAnAudioBookAbandonedEarnsInProportionToTheMinutesHeard(): void
    {
        $reading = $this->listeningOf($this->anyCurrentUser(), ReadingStatusRegistry::ABANDONED, minutes: 600, pages: 300);
        $reading->stoppedAtPosition = 180;

        self::assertSame([StatRegistry::INTELLIGENCE => 720], $this->byStat($this->evaluator->evaluate($reading)));
    }

    public function testAnAbandonedBookEarnsThePagesUpToItsStoppingPageAndNoBonus(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::ABANDONED, pageCount: 300);
        $reading->stoppedAtPosition = 120;

        self::assertSame([StatRegistry::INTELLIGENCE => 1200], $this->byStat($this->evaluator->evaluate($reading)));
    }

    /** What finishing it would earn, as earned now: what its line shows before it ends. */
    public function testAnOpenReadingIsAnsweredAsReadNow(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::TO_READ, pageCount: 96);

        $gains = $this->evaluator->evaluate($reading);

        self::assertSame([StatRegistry::INTELLIGENCE => 960, StatRegistry::WILLPOWER => 100], $this->byStat($gains));
        self::assertEquals(new DateTimeImmutable(self::NOW), $gains[0]->earnedAt);
    }

    /**
     * @param list<ExperienceGainDataModel> $gains
     *
     * @return array<string, int>
     */
    private function byStat(array $gains): array
    {
        $byStat = [];
        foreach ($gains as $gain) {
            $byStat[$gain->stat] = $gain->amount;
        }

        return $byStat;
    }
}
