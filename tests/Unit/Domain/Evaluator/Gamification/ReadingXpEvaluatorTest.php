<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Evaluator\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\Evaluator\Gamification\ReadingXpEvaluator;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Registry\Gamification\StatRegistry;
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

    /** Read in a 186-page edition, then the person says they own the 160-page one: it earned 1 860 all the same. */
    public function testAReadBookEarnsByTheEditionItWasReadIn(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ, pageCount: 160);
        $reading->currentPage = 186;

        self::assertSame([StatRegistry::INTELLIGENCE => 1860, StatRegistry::WILLPOWER => 100], $this->byStat($this->evaluator->evaluate($reading)));
    }

    public function testAnAbandonedBookEarnsThePagesUpToItsStoppingPageAndNoBonus(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::ABANDONED, pageCount: 300);
        $reading->stoppedAtPage = 120;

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
