<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Evaluator\Training;

use App\Domain\Evaluator\Training\NextPositionEvaluator;
use App\Tests\CurrentUserTrait;
use App\Tests\RoutineTreeTrait;
use PHPUnit\Framework\TestCase;

final class NextPositionEvaluatorTest extends TestCase
{
    use CurrentUserTrait;
    use RoutineTreeTrait;

    public function testTheFirstOneIsZero(): void
    {
        self::assertSame(0, (new NextPositionEvaluator())->evaluate($this->routineOf($this->anyCurrentUser())->blocks));
    }

    /** After every one already there, gaps and all — whatever order they are held in. */
    public function testTheNextOneGoesAfterEveryOneAlreadyThere(): void
    {
        $routine = $this->routineOf($this->anyCurrentUser());
        $block = $this->routineBlockIn($routine, 4);
        $this->routineBlockIn($routine, 1);
        $exercise = $this->routineExerciseIn($block, position: 2);
        $this->routineSetIn($exercise, 7);

        self::assertSame(5, (new NextPositionEvaluator())->evaluate($routine->blocks));
        self::assertSame(3, (new NextPositionEvaluator())->evaluate($block->exercises));
        self::assertSame(8, (new NextPositionEvaluator())->evaluate($exercise->sets));
    }
}
