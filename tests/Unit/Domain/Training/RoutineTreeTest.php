<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Training;

use App\Domain\Training\RoutineTree;
use App\Tests\CurrentUserTrait;
use App\Tests\RoutineTreeTrait;
use PHPUnit\Framework\TestCase;

final class RoutineTreeTest extends TestCase
{
    use CurrentUserTrait;
    use RoutineTreeTrait;

    private RoutineTree $tree;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tree = new RoutineTree();
    }

    /** Each movement once, in routine order. */
    public function testItReadsTheMovementsItHolds(): void
    {
        $routine = $this->routineOf($this->anyCurrentUser());
        $bench = $this->barbellMovement(1);
        $pushUp = $this->bodyweightMovement(2);
        $first = $this->routineBlockIn($routine, 0);
        $second = $this->routineBlockIn($routine, 1);
        $this->routineExerciseIn($first, $pushUp);
        $this->routineExerciseIn($second, $bench);
        $this->routineExerciseIn($second, $pushUp, 1);

        self::assertSame([$pushUp, $bench], $this->tree->movements($routine));
    }

    public function testAnEmptyRoutineHoldsNothing(): void
    {
        $routine = $this->routineOf($this->anyCurrentUser());

        self::assertSame([], $this->tree->movements($routine));
    }
}
