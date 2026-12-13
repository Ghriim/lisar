<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Training;

use App\Domain\DTO\DataModel\Training\EquipmentDataModel;
use App\Domain\DTO\DataModel\Training\MovementDataModel;
use App\Domain\DTO\DataModel\Training\MovementFamilyDataModel;
use App\Domain\DTO\DataModel\Training\MuscleDataModel;
use App\Domain\DTO\DataModel\Training\MuscleGroupDataModel;
use App\Domain\DTO\Input\Training\UpdateMovementDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Validation\Constraint\Common\IsAdminConstraint;
use App\Domain\Validation\Constraint\Training\MovementEquipmentsConstraint;
use App\Domain\Validation\Constraint\Training\MovementFamilyUsableConstraint;
use App\Domain\Validation\Constraint\Training\MovementMeasureConstraint;
use App\Domain\Validation\Constraint\Training\MovementMusclesConstraint;
use App\Domain\Validation\Constraint\Training\MovementNameAvailableConstraint;
use App\Domain\Validation\Validator\Training\UpdateMovementValidator;
use App\Tests\CurrentUserTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class UpdateMovementValidatorTest extends TestCase
{
    use CurrentUserTrait;

    private UpdateMovementValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new UpdateMovementValidator(Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator());
    }

    public function testItAcceptsAWellFormedMovement(): void
    {
        $this->validator->validate(
            $this->currentAdmin(),
            $this->input(description: 'Lie on the bench.', videoUrl: 'https://example.com/bench-press'), $this->current(),
            null,
            $this->family(1, true),
            $this->muscle(1),
            [$this->muscle(2)],
            [$this->equipment(1)],
        );

        $this->expectNotToPerformAssertions();
    }

    /** A user's token on the back-office: refused on that alone. */
    public function testItRefusesANonAdministrator(): void
    {
        try {
            $this->validator->validate(
                $this->anyCurrentUser(),
                $this->input(description: 'Lie on the bench.', videoUrl: 'https://example.com/bench-press'), $this->current(),
                null,
                $this->family(1, true),
                $this->muscle(1),
                [$this->muscle(2)],
                [$this->equipment(1)],
            );
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateMovementValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['currentUser' => [IsAdminConstraint::NOT_ALLOWED]], $exception->violations);
        }
    }

    public function testItAcceptsABodyweightMovementWithNoSecondaryMuscle(): void
    {
        $this->validator->validate(
            $this->currentAdmin(),
            $this->input(secondaryMuscleIds: [], equipmentIds: []), $this->current(),
            null,
            $this->family(1, true),
            $this->muscle(1),
            [],
            [],
        );

        $this->expectNotToPerformAssertions();
    }

    public function testItAcceptsDuplicatedIdsAsOne(): void
    {
        $this->validator->validate(
            $this->currentAdmin(),
            $this->input(secondaryMuscleIds: [2, 2], equipmentIds: [1, 1]), $this->current(),
            null,
            $this->family(1, true),
            $this->muscle(1),
            [$this->muscle(2)],
            [$this->equipment(1)],
        );

        $this->expectNotToPerformAssertions();
    }

    public function testItRejectsTheShapeOfTheInput(): void
    {
        try {
            $this->validator->validate(
                $this->currentAdmin(),
                $this->input(name: '', description: str_repeat('a', 5001), videoUrl: 'not a url'), $this->current(),
                null,
                $this->family(1, true),
                $this->muscle(1),
                [$this->muscle(2)],
                [$this->equipment(1)],
            );
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateMovementValidator::ERROR_CODE, $exception->errorCode);
            self::assertContains('name_required', $exception->violations['name']);
            self::assertContains('description_too_long', $exception->violations['description']);
            self::assertContains('video_url_invalid', $exception->violations['videoUrl']);
        }
    }

    public function testItRejectsATooLongNameAndVideoUrl(): void
    {
        try {
            $this->validator->validate(
                $this->currentAdmin(),
                $this->input(name: str_repeat('a', 129), videoUrl: 'https://example.com/'.str_repeat('a', 512)), $this->current(),
                null,
                $this->family(1, true),
                $this->muscle(1),
                [$this->muscle(2)],
                [$this->equipment(1)],
            );
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertContains('name_too_long', $exception->violations['name']);
            self::assertContains('video_url_too_long', $exception->violations['videoUrl']);
        }
    }

    public function testItRejectsAMissingFamilyAndMissingMuscles(): void
    {
        try {
            $this->validator->validate(
                $this->currentAdmin(),
                $this->input(), $this->current(),
                null,
                null,
                null,
                [],
                [],
            );
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertContains(MovementFamilyUsableConstraint::MOVEMENT_FAMILY_NOT_FOUND, $exception->violations['movementFamilyId']);
            self::assertContains(MovementMusclesConstraint::PRIMARY_MUSCLE_NOT_FOUND, $exception->violations['primaryMuscleId']);
            self::assertContains(MovementMusclesConstraint::SECONDARY_MUSCLE_NOT_FOUND, $exception->violations['secondaryMuscleIds']);
            self::assertContains(MovementEquipmentsConstraint::EQUIPMENT_NOT_FOUND, $exception->violations['equipmentIds']);
        }
    }

    /** Required, from 0.01 to 1000. */
    public function testItRejectsAnExperienceBaseMissingOrOutOfRange(): void
    {
        foreach ([[null, 'experience_base_required'], [0.0, 'experience_base_invalid'], [1000.5, 'experience_base_invalid']] as [$base, $violation]) {
            try {
                $this->validator->validate(
                    $this->currentAdmin(),
                    $this->input(experienceBase: $base), $this->current(),
                    null,
                    $this->family(1, true),
                    $this->muscle(1),
                    [$this->muscle(2)],
                    [$this->equipment(1)],
                );
                self::fail('Expected ValidationException');
            } catch (ValidationException $exception) {
                self::assertSame(['experienceBase' => [$violation]], $exception->violations);
            }
        }
    }

    public function testItAccumulatesEveryViolation(): void
    {
        $other = new MovementDataModel();
        $other->id = 99;

        try {
            $this->validator->validate(
                $this->currentAdmin(),
                $this->input(primaryMuscleId: 5, secondaryMuscleIds: [5, 6], equipmentIds: [7], tracksReps: false, tracksWeight: true), $this->current(),
                $other,
                $this->family(5, false),
                $this->muscle(5, false),
                [$this->muscle(5, false), $this->muscle(6, true, false)],
                [$this->equipment(7, false)],
            );
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateMovementValidator::ERROR_CODE, $exception->errorCode);
            self::assertContains(MovementNameAvailableConstraint::NAME_ALREADY_USED, $exception->violations['name']);
            self::assertContains(MovementFamilyUsableConstraint::MOVEMENT_FAMILY_INACTIVE, $exception->violations['movementFamilyId']);
            self::assertContains(MovementMusclesConstraint::PRIMARY_MUSCLE_UNAVAILABLE, $exception->violations['primaryMuscleId']);
            self::assertContains(MovementMusclesConstraint::SECONDARY_MUSCLE_UNAVAILABLE, $exception->violations['secondaryMuscleIds']);
            self::assertContains(MovementMusclesConstraint::PRIMARY_MUSCLE_ALSO_SECONDARY, $exception->violations['secondaryMuscleIds']);
            self::assertContains(MovementEquipmentsConstraint::EQUIPMENT_INACTIVE, $exception->violations['equipmentIds']);
            self::assertContains(MovementMeasureConstraint::MEASURE_REQUIRED, $exception->violations['measure']);
        }
    }

    public function testAMovementMayKeepItsOwnName(): void
    {
        $this->validator->validate(
            $this->currentAdmin(),
            $this->input(),
            $this->current(),
            $this->current(),
            $this->family(1, true),
            $this->muscle(1),
            [$this->muscle(2)],
            [$this->equipment(1)],
        );

        $this->expectNotToPerformAssertions();
    }

    public function testWhatWasRetiredSinceMayStay(): void
    {
        $this->validator->validate(
            $this->currentAdmin(),
            $this->input(),
            $this->current(false),
            null,
            $this->family(1, false),
            $this->muscle(1, false),
            [$this->muscle(2, true, false)],
            [$this->equipment(1, false)],
        );

        $this->expectNotToPerformAssertions();
    }

    public function testWhatIsRetiredMayNotBeTakenOn(): void
    {
        try {
            $this->validator->validate(
                $this->currentAdmin(),
                $this->input(movementFamilyId: 3, primaryMuscleId: 3, secondaryMuscleIds: [4], equipmentIds: [3]),
                $this->current(),
                null,
                $this->family(3, false),
                $this->muscle(3, false),
                [$this->muscle(4, false)],
                [$this->equipment(3, false)],
            );
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertContains(MovementFamilyUsableConstraint::MOVEMENT_FAMILY_INACTIVE, $exception->violations['movementFamilyId']);
            self::assertContains(MovementMusclesConstraint::PRIMARY_MUSCLE_UNAVAILABLE, $exception->violations['primaryMuscleId']);
            self::assertContains(MovementMusclesConstraint::SECONDARY_MUSCLE_UNAVAILABLE, $exception->violations['secondaryMuscleIds']);
            self::assertContains(MovementEquipmentsConstraint::EQUIPMENT_INACTIVE, $exception->violations['equipmentIds']);
        }
    }

    /**
     * @param list<int> $secondaryMuscleIds
     * @param list<int> $equipmentIds
     */
    private function input(
        string $name = 'Bench press (barbell)',
        int $movementFamilyId = 1,
        int $primaryMuscleId = 1,
        ?string $description = null,
        ?string $videoUrl = null,
        array $secondaryMuscleIds = [2],
        array $equipmentIds = [1],
        bool $tracksReps = true,
        bool $tracksWeight = true,
        string $primaryStat = StatRegistry::STRENGTH,
        array $secondaryStats = [StatRegistry::ENDURANCE],
        ?float $experienceBase = 0.05,
    ): UpdateMovementDataInput {
        return new UpdateMovementDataInput(
            $name,
            $movementFamilyId,
            $primaryMuscleId,
            $description,
            $videoUrl,
            $secondaryMuscleIds,
            $equipmentIds,
            $tracksReps,
            $tracksWeight,
            primaryStat: $primaryStat,
            secondaryStats: $secondaryStats,
            experienceBase: $experienceBase,
        );
    }

    private function family(int $id, bool $isActive): MovementFamilyDataModel
    {
        $family = new MovementFamilyDataModel();
        $family->id = $id;
        $family->name = 'Bench press';
        $family->isActive = $isActive;

        return $family;
    }

    private function muscle(int $id, bool $isActive = true, bool $isGroupActive = true): MuscleDataModel
    {
        $group = new MuscleGroupDataModel();
        $group->id = 100 + $id;
        $group->name = 'Group '.$id;
        $group->isActive = $isGroupActive;

        $muscle = new MuscleDataModel();
        $muscle->id = $id;
        $muscle->name = 'Muscle '.$id;
        $muscle->muscleGroup = $group;
        $muscle->isActive = $isActive;

        return $muscle;
    }

    private function equipment(int $id, bool $isActive = true): EquipmentDataModel
    {
        $equipment = new EquipmentDataModel();
        $equipment->id = $id;
        $equipment->name = 'Equipment '.$id;
        $equipment->isActive = $isActive;

        return $equipment;
    }

    /**
     * Bench press (barbell), in family 1, on muscle 1 with muscle 2 as secondary, done with
     * equipment 1. Pass false to have all of those retired since.
     */
    private function current(bool $referencesActive = true): MovementDataModel
    {
        $movement = new MovementDataModel();
        $movement->id = 10;
        $movement->name = 'Bench press (barbell)';
        $movement->movementFamily = $this->family(1, $referencesActive);
        $movement->primaryMuscle = $this->muscle(1, $referencesActive);
        $movement->secondaryMuscles->add($this->muscle(2, true, $referencesActive));
        $movement->equipments->add($this->equipment(1, $referencesActive));

        return $movement;
    }
}
