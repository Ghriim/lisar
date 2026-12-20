<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\EventHandler;

use App\Domain\DTO\Event\Arithmetic\ArithmeticQuestionUpdatedEvent;
use App\Domain\DTO\Event\Habits\HabitEntryCreatedEvent;
use App\Domain\DTO\Event\Habits\HabitEntryUpdatedEvent;
use App\Domain\DTO\Event\Habits\HabitSubscriptionCreatedEvent;
use App\Domain\DTO\Event\Habits\HabitSubscriptionUpdatedEvent;
use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\DTO\Event\Library\UserBookCreatedEvent;
use App\Domain\DTO\Event\Library\UserBookDeletedEvent;
use App\Domain\DTO\Event\Library\UserBookUpdatedEvent;
use App\Domain\DTO\Event\Planning\TaskPlanningEntryCreatedEvent;
use App\Domain\DTO\Event\Planning\TaskPlanningEntryDeletedEvent;
use App\Domain\DTO\Event\Planning\TaskPlanningEntryUpdatedEvent;
use App\Domain\DTO\Event\Todo\TaskUpdatedEvent;
use App\Domain\DTO\Event\Todo\TodoUpdatedEvent;
use App\Domain\DTO\Event\Tracking\HydrationEntryCreatedEvent;
use App\Domain\DTO\Event\Tracking\HydrationEntryDeletedEvent;
use App\Domain\DTO\Event\Tracking\HydrationEntryUpdatedEvent;
use App\Domain\DTO\Event\Tracking\StepDayCreatedEvent;
use App\Domain\DTO\Event\Tracking\StepDayUpdatedEvent;
use App\Domain\DTO\Event\Training\WorkoutBlockDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutCreatedEvent;
use App\Domain\DTO\Event\Training\WorkoutDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutExerciseDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetCreatedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetDeletedEvent;
use App\Domain\DTO\Event\Training\WorkoutSetUpdatedEvent;
use App\Domain\DTO\Event\Training\WorkoutUpdatedEvent;
use App\Domain\DTO\Event\User\UserCreatedEvent;
use App\Infrastructure\EventHandler\Gamification\EarnArithmeticExperienceEventHandler;
use App\Infrastructure\EventHandler\Gamification\EarnHabitExperienceEventHandler;
use App\Infrastructure\EventHandler\Gamification\EarnReadingExperienceEventHandler;
use App\Infrastructure\EventHandler\Gamification\EarnTaskExperienceEventHandler;
use App\Infrastructure\EventHandler\Gamification\EarnWorkoutExperienceEventHandler;
use App\Infrastructure\EventHandler\Habits\SyncHydrationHabitsEventHandler;
use App\Infrastructure\EventHandler\Habits\SyncStepHabitsEventHandler;
use App\Infrastructure\EventHandler\Habits\SyncWorkoutHabitsEventHandler;
use App\Infrastructure\EventHandler\Library\RefreshBookRatingEventHandler;
use App\Infrastructure\EventHandler\Planning\CreateDefaultHabitPlanningEntryEventHandler;
use App\Infrastructure\EventHandler\Planning\DeleteHabitPlanningEntriesEventHandler;
use App\Infrastructure\EventHandler\Planning\DeleteTodoPlanningEntriesEventHandler;
use App\Infrastructure\EventHandler\Planning\SyncPlannedTasksEventHandler;
use App\Infrastructure\EventHandler\SynchronousEventDispatcher;
use App\Infrastructure\EventHandler\Todo\CreateDefaultTodoEventHandler;
use App\Infrastructure\EventHandler\Training\RefreshPersonalBestsEventHandler;
use App\Infrastructure\EventHandler\Training\RefreshWorkoutSummaryEventHandler;
use App\Tests\Integration\Event\RecordingEventDispatcher;
use ReflectionMethod;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The wiring the use case tests no longer cross: which handlers the container hands each event to.
 * The table of domain-events.md, checked against the container.
 */
final class SynchronousEventDispatcherTest extends KernelTestCase
{
    public function testEachEventReachesItsHandlers(): void
    {
        $dispatcher = self::getContainer()->get(RecordingEventDispatcher::class.'.inner');
        self::assertInstanceOf(SynchronousEventDispatcher::class, $dispatcher);

        $handlersByEvent = [];
        foreach ((new ReflectionMethod(SynchronousEventDispatcher::class, 'handlersByEvent'))->invoke($dispatcher) as $eventClass => $handlers) {
            $handlerClasses = array_map(static fn (object $handler): string => $handler::class, $handlers);
            sort($handlerClasses);
            $handlersByEvent[$eventClass] = $handlerClasses;
        }
        ksort($handlersByEvent);

        $records = RefreshPersonalBestsEventHandler::class;
        $summary = RefreshWorkoutSummaryEventHandler::class;
        $xp = EarnWorkoutExperienceEventHandler::class;
        $expected = [
            HabitEntryCreatedEvent::class => [EarnHabitExperienceEventHandler::class],
            HabitEntryUpdatedEvent::class => [EarnHabitExperienceEventHandler::class],
            HabitSubscriptionCreatedEvent::class => [CreateDefaultHabitPlanningEntryEventHandler::class],
            HabitSubscriptionUpdatedEvent::class => [CreateDefaultHabitPlanningEntryEventHandler::class, DeleteHabitPlanningEntriesEventHandler::class],
            HydrationEntryCreatedEvent::class => [SyncHydrationHabitsEventHandler::class],
            HydrationEntryDeletedEvent::class => [SyncHydrationHabitsEventHandler::class],
            HydrationEntryUpdatedEvent::class => [SyncHydrationHabitsEventHandler::class],
            ReadingUpdatedEvent::class => [EarnReadingExperienceEventHandler::class],
            ArithmeticQuestionUpdatedEvent::class => [EarnArithmeticExperienceEventHandler::class],
            UserBookCreatedEvent::class => [RefreshBookRatingEventHandler::class],
            UserBookDeletedEvent::class => [RefreshBookRatingEventHandler::class],
            UserBookUpdatedEvent::class => [RefreshBookRatingEventHandler::class],
            StepDayCreatedEvent::class => [SyncStepHabitsEventHandler::class],
            StepDayUpdatedEvent::class => [SyncStepHabitsEventHandler::class],
            TaskPlanningEntryCreatedEvent::class => [SyncPlannedTasksEventHandler::class],
            TaskPlanningEntryDeletedEvent::class => [SyncPlannedTasksEventHandler::class],
            TaskPlanningEntryUpdatedEvent::class => [SyncPlannedTasksEventHandler::class],
            TaskUpdatedEvent::class => [EarnTaskExperienceEventHandler::class],
            TodoUpdatedEvent::class => [DeleteTodoPlanningEntriesEventHandler::class],
            UserCreatedEvent::class => [CreateDefaultTodoEventHandler::class],
            WorkoutBlockDeletedEvent::class => [$xp, $records, $summary],
            WorkoutCreatedEvent::class => [$summary],
            WorkoutDeletedEvent::class => [SyncWorkoutHabitsEventHandler::class, $records],
            WorkoutExerciseDeletedEvent::class => [$xp, $records, $summary],
            WorkoutSetCreatedEvent::class => [$xp, $records, $summary],
            WorkoutSetDeletedEvent::class => [$xp, $records, $summary],
            WorkoutSetUpdatedEvent::class => [$xp, $records, $summary],
            WorkoutUpdatedEvent::class => [$xp, SyncWorkoutHabitsEventHandler::class, $records],
        ];
        foreach ($expected as &$handlerClasses) {
            sort($handlerClasses);
        }
        ksort($expected);

        self::assertSame($expected, $handlersByEvent);
    }
}
