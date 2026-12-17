<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Evaluator\Gamification;

use App\Domain\Evaluator\Gamification\LevelProgressEvaluator;
use App\Domain\Factory\ValueObjectFactory\LevelProgressValueObjectFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** From level N to level N + 1: 50 × N². */
final class LevelProgressEvaluatorTest extends TestCase
{
    /** @return iterable<string, array{int, int, int, int}> experience, level, into the level, for the next */
    public static function progresses(): iterable
    {
        yield 'nothing yet' => [0, 1, 0, 50];
        yield 'one short of level 2' => [49, 1, 49, 50];
        yield 'level 2' => [50, 2, 0, 200];
        yield 'one short of level 3' => [249, 2, 199, 200];
        yield 'level 3' => [250, 3, 0, 450];
        yield 'level 4' => [700, 4, 0, 800];
        yield 'one short of level 10' => [14_249, 9, 4_049, 4_050];
        yield 'level 10' => [14_250, 10, 0, 5_000];
    }

    #[DataProvider('progresses')]
    public function testExperienceGivesALevelAndHowFarItIsFromTheNext(int $experience, int $level, int $intoLevel, int $forNext): void
    {
        $progress = (new LevelProgressEvaluator(new LevelProgressValueObjectFactory()))->evaluate($experience);

        self::assertSame($level, $progress->level);
        self::assertSame($experience, $progress->experience);
        self::assertSame($intoLevel, $progress->experienceIntoLevel);
        self::assertSame($forNext, $progress->experienceForNextLevel);
    }
}
