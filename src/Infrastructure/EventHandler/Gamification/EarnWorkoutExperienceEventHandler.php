<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Training\WorkoutBlockDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutExerciseDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetCreatedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetUpdatedEvent;
use App\Domain\DTO\Event\Training\WorkoutUpdatedEvent;
use App\Domain\Gamification\XpEvaluator\WorkoutXpEvaluator;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Infrastructure\EventHandler\EventHandlerInterface;
use LogicException;

use function sprintf;

/**
 * A workout finished earns what WorkoutXpEvaluator gives it. Corrected afterwards — a set added,
 * corrected or removed, a movement or a block removed — it takes back what it earned and earns
 * again by what it now holds: a finished workout can only be corrected the day it was finished,
 * so its experience follows it that long. A workout in progress earns nothing yet, and a write
 * that does not finish it — a rename, a note — moves nothing.
 *
 * A workout deleted takes its gains with it through the database (`ON DELETE CASCADE`): nothing
 * to do here.
 */
final readonly class EarnWorkoutExperienceEventHandler implements EventHandlerInterface
{
    public function __construct(
        private WorkoutXpEvaluator $workoutXpEvaluator,
        private ExperienceGainPersisterGateway $experienceGainPersisterGateway,
    ) {
    }

    public static function getSupportedEvents(): array
    {
        return [
            WorkoutUpdatedEvent::class,
            WorkoutSetCreatedEvent::class,
            WorkoutSetUpdatedEvent::class,
            WorkoutSetDeletedEvent::class,
            WorkoutExerciseDeletedEvent::class,
            WorkoutBlockDeletedEvent::class,
        ];
    }

    public function handle(EventInterface $event): void
    {
        if ($event instanceof WorkoutUpdatedEvent) {
            if (true === $event->finishes) {
                $this->earn($event->workout);
            }

            return;
        }

        $workout = $this->workoutOf($event);
        if (null === $workout->finishedAt) {
            return;
        }

        $this->experienceGainPersisterGateway->deleteAllForWorkout($workout);
        $this->earn($workout);
    }

    private function earn(WorkoutDataModel $workout): void
    {
        foreach ($this->workoutXpEvaluator->evaluate($workout) as $gain) {
            $this->experienceGainPersisterGateway->create($gain);
        }
    }

    private function workoutOf(EventInterface $event): WorkoutDataModel
    {
        return match (true) {
            $event instanceof WorkoutSetCreatedEvent, $event instanceof WorkoutSetUpdatedEvent => $event->set->exercise->block->workout,
            $event instanceof WorkoutSetDeletedEvent, $event instanceof WorkoutExerciseDeletedEvent, $event instanceof WorkoutBlockDeletedEvent => $event->workout,
            default => throw new LogicException(sprintf('%s does not handle %s.', self::class, $event::class)),
        };
    }
}
