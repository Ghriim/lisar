<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Constraint\Training;

use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;
use PHPUnit\Framework\TestCase;

final class WorkoutNotFrozenConstraintTest extends TestCase
{
    public function testAWorkoutNotFrozenIsAccepted(): void
    {
        self::assertSame([], WorkoutNotFrozenConstraint::validate(false));
    }

    public function testAFrozenWorkoutIsRefused(): void
    {
        self::assertSame(['workout' => [WorkoutNotFrozenConstraint::FROZEN]], WorkoutNotFrozenConstraint::validate(true));
    }

    public function testItAddsToTheViolationsAlreadyThere(): void
    {
        $violations = WorkoutNotFrozenConstraint::validate(true, ['name' => ['name_too_long']]);

        self::assertSame(['name_too_long'], $violations['name']);
        self::assertArrayHasKey('workout', $violations);
    }
}
