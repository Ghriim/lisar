<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Training;

use App\Domain\DTO\Input\Training\UpdateWorkoutDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Training\WorkoutNotFrozenConstraint;
use App\Domain\Validation\Validator\Training\UpdateWorkoutValidator;
use App\Tests\CurrentUserTrait;
use App\Tests\WorkoutTreeTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class UpdateWorkoutValidatorTest extends TestCase
{
    use CurrentUserTrait;
    use WorkoutTreeTrait;

    private UpdateWorkoutValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new UpdateWorkoutValidator(Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator());
    }

    public function testItAcceptsAFullUpdate(): void
    {
        $this->validator->validate($this->anyCurrentUser(), $this->workoutOf($this->anyCurrentUser()), new UpdateWorkoutDataInput('Push', 'Bonne séance', 4), $this->today());

        $this->expectNotToPerformAssertions();
    }

    /** Past the day it was finished: refused on that alone, whatever the call carries. */
    public function testItRefusesAFrozenWorkout(): void
    {
        try {
            $this->validator->validate($this->anyCurrentUser(), $this->frozen($this->workoutOf($this->anyCurrentUser())), new UpdateWorkoutDataInput('Push', 'Bonne séance', 4), $this->today());
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateWorkoutValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['workout' => [WorkoutNotFrozenConstraint::FROZEN]], $exception->violations);
        }
    }

    /** Someone else's workout: refused on that alone, whatever else the call carries. */
    public function testItRefusesSomeoneElsesWorkout(): void
    {
        try {
            $this->validator->validate($this->currentUser(99), $this->workoutOf($this->anyCurrentUser()), new UpdateWorkoutDataInput('Push', 'Bonne séance', 4), $this->today());
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateWorkoutValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }
    }

    public function testItAcceptsAnEmptyUpdate(): void
    {
        $this->validator->validate($this->anyCurrentUser(), $this->workoutOf($this->anyCurrentUser()), new UpdateWorkoutDataInput(), $this->today());

        $this->expectNotToPerformAssertions();
    }

    public function testItRejectsAFeelingOutsideOneToFive(): void
    {
        foreach ([0, 6] as $feeling) {
            try {
                $this->validator->validate($this->anyCurrentUser(), $this->workoutOf($this->anyCurrentUser()), new UpdateWorkoutDataInput(feeling: $feeling), $this->today());
                self::fail('Expected ValidationException');
            } catch (ValidationException $exception) {
                self::assertSame(UpdateWorkoutValidator::ERROR_CODE, $exception->errorCode);
                self::assertSame(['feeling_invalid'], $exception->violations['feeling']);
            }
        }
    }

    public function testItAccumulatesEveryViolation(): void
    {
        try {
            $this->validator->validate($this->anyCurrentUser(), $this->workoutOf($this->anyCurrentUser()), new UpdateWorkoutDataInput(str_repeat('a', 129), str_repeat('a', 5001), 9), $this->today());
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['name_too_long'], $exception->violations['name']);
            self::assertSame(['note_too_long'], $exception->violations['note']);
            self::assertSame(['feeling_invalid'], $exception->violations['feeling']);
        }
    }
}
