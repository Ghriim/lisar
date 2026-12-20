# Events raised by a write

What follows from a write — a record rebuilt because a set was ticked — is not written in the
persister that made the write, nor in the use case that called it. **The persister raises an
event; handlers react to it, synchronously, in the same transaction.** This page is the
convention; `RefreshPersonalBestsEventHandler` is the first handler built on it.

These are *internal* events. The inbound bus of the blueprint's §6.16 is another thing: events
from outside, named by versioned strings and validated against a schema. Nothing here crosses the
process.

## The pieces

| Piece | Where | What it is |
| --- | --- | --- |
| event | `Domain/DTO/Event/<Perimeter>/<Thing><Past>Event.php` | `final readonly`, implements `EventInterface`, carries data models |
| dispatcher contract | `Domain/Event/EventDispatcherInterface.php` | `dispatch(EventInterface)` |
| dispatcher | `Infrastructure/EventHandler/SynchronousEventDispatcher.php` | runs every handler of the event, in order, before returning |
| handler contract | `Infrastructure/EventHandler/EventHandlerInterface.php` | tagged `app.event_handler`; `getSupportedEvents()` (static) and `handle()` |
| handler | `Infrastructure/EventHandler/<Perimeter>/<Action>EventHandler.php` | reads through provider gateways, writes through persister gateways |

Implementing `EventHandlerInterface` is the whole registration: the interface carries the tag, and
the dispatcher indexes every tagged handler by the event classes it declares — on its first
dispatch, not when it is built, so that a handler may depend on a persister that dispatches. Several handlers may
listen to one event; none may count on running before another.

## The rules

- **An event is named for what happened, in the past**: `WorkoutSetUpdatedEvent`, never
  `RefreshRecordsEvent`. The event does not know who listens.
- **It is raised by the persister, after its flush**, so every write reaches it — a use case, a
  fixture, a command — without anyone remembering to.
- **It carries what its handlers need, read before the write when the write destroys it.** A
  deleted set no longer knows its owner: `WorkoutSetDeletedEvent` takes the owner and the movement
  while they are still there.
- **The write and its handlers are one transaction.** The persister runs both inside
  `AbstractBaseMysqlPersister::inTransaction()`; a handler that throws rolls the write back with it,
  so a write never stands without what follows from it.
- **A handler's own writes raise nothing.** A persister used by handlers only — the personal bests'
  — does not dispatch; a chain of handlers triggering handlers is how a request ends up doing
  everything twice. **One exception**: `HabitEntryPersister` dispatches when a tracker's handler
  keeps a habit through it, so that the day earns its experience like one kept by hand
  ([What a habit day earns](#what-a-habit-day-earns)). The chain is one link long: what handles a
  habit day writes gains, which raise nothing.
- **A handler holds no business rule it could hand to the domain.** It gathers, calls a domain
  factory or service, and writes. The rule — what beats a record — is unit-tested in the domain.
- **An event that only matters for some changes says so**: it carries what changed, read from
  Doctrine's original data before the flush (`AbstractBaseMysqlPersister::originalValueOf()`),
  or from what is deleted before it goes, and the handler skips the rest without a query.
  `WorkoutSetUpdatedEvent` says whether the set was done before (`wasCompleteBefore`), the
  deletions whether what went held a done set, `WorkoutUpdatedEvent` whether the write finishes
  the workout (`finishes`): a set done neither before nor after, a finished workout renamed, move
  no record and no habit.

## Testing

A use case test does not run the handlers: in the test environment the dispatcher records the
events and stops there. The use case asserts the event it raised and what it carries; each handler
has its own integration test, which hands it the event a real write raised, and its own query
budget; one test checks the table below against the container. The how is in
[backend-architecture.md §9.3](backend-architecture.md#93-integration-tests-use-cases).

## What exists

| Event | Raised by | Handled by |
| --- | --- | --- |
| `WorkoutCreatedEvent` | `WorkoutPersister::create` | `RefreshWorkoutSummaryEventHandler` |
| `WorkoutSetCreatedEvent` · `WorkoutSetUpdatedEvent` · `WorkoutSetDeletedEvent` | `WorkoutSetPersister` | `RefreshPersonalBestsEventHandler`, `RefreshWorkoutSummaryEventHandler`, `EarnWorkoutExperienceEventHandler` |
| `WorkoutExerciseDeletedEvent` | `WorkoutExercisePersister::delete` | `RefreshPersonalBestsEventHandler`, `RefreshWorkoutSummaryEventHandler`, `EarnWorkoutExperienceEventHandler` |
| `WorkoutBlockDeletedEvent` | `WorkoutBlockPersister::delete` | `RefreshPersonalBestsEventHandler`, `RefreshWorkoutSummaryEventHandler`, `EarnWorkoutExperienceEventHandler` |
| `WorkoutUpdatedEvent` | `WorkoutPersister::update` | `RefreshPersonalBestsEventHandler`, `SyncWorkoutHabitsEventHandler`, `EarnWorkoutExperienceEventHandler` |
| `WorkoutDeletedEvent` | `WorkoutPersister::delete` | `RefreshPersonalBestsEventHandler`, `SyncWorkoutHabitsEventHandler` |
| `HydrationEntryCreatedEvent` · `HydrationEntryUpdatedEvent` · `HydrationEntryDeletedEvent` | `HydrationEntryPersister` | `SyncHydrationHabitsEventHandler` |
| `StepDayCreatedEvent` · `StepDayUpdatedEvent` | `StepDayPersister` | `SyncStepHabitsEventHandler` |
| `HabitSubscriptionCreatedEvent` | `HabitSubscriptionPersister::create` | `CreateDefaultHabitPlanningEntryEventHandler` |
| `HabitSubscriptionUpdatedEvent` | `HabitSubscriptionPersister::update` | `DeleteHabitPlanningEntriesEventHandler`, `CreateDefaultHabitPlanningEntryEventHandler` |
| `TaskPlanningEntryCreatedEvent` · `TaskPlanningEntryUpdatedEvent` · `TaskPlanningEntryDeletedEvent` | `TaskPlanningEntryPersister` | `SyncPlannedTasksEventHandler` |
| `TaskUpdatedEvent` | `TaskPersister::update` | `EarnTaskExperienceEventHandler` |
| `ReadingUpdatedEvent` | `ReadingPersister::update` | `EarnReadingExperienceEventHandler` |
| `UserBookCreatedEvent` · `UserBookUpdatedEvent` · `UserBookDeletedEvent` | `UserBookPersister` | `RefreshBookRatingEventHandler` |
| `HabitEntryCreatedEvent` · `HabitEntryUpdatedEvent` | `HabitEntryPersister` | `EarnHabitExperienceEventHandler` |
| `ArithmeticQuestionUpdatedEvent` | `ArithmeticQuestionPersister::update` | `EarnArithmeticExperienceEventHandler` |

### What a task earns

`TaskPersister::update` says whether the write is the one marking the task done (`completes`) or
the one reopening it (`reopens`), both read from `completedAt`'s original value. On `completes`,
`EarnTaskExperienceEventHandler` writes the gains `TaskXpEvaluator` gives it (by its priority,
to its category's stat, a subtask as much as a task), linked to the task; on `reopens`, it deletes that task's gains in
one statement. Any other write of the task moves nothing: what was earned stays as it was earned.
Deleting a done task keeps its gain — the link alone is cleared (`ON DELETE SET NULL`).

### What a reading earns

`ReadingPersister::update` reads the status and the stopping page as they were, and says whether
the write ends the reading (`ends`) and whether what it earned goes back (`takesBack`). Ending it —
« Lu » or « Abandonné » — `ends`; reopening it `takesBack`; ending it otherwise than it was — another
stopping page — does both. `EarnReadingExperienceEventHandler` deletes the reading's gains in one
statement on `takesBack`, then writes those `ReadingXpEvaluator` gives it on `ends` (10 per page
read to Intelligence — in audio 80 % of the edition's theoretical pages, or 4 per minute heard —, and
read to the end 100 to Volonté), linked to the reading. Starting it or
moving its position moves nothing, and so does changing an open reading's edition: a reading ended
keeps the edition it was read in, and cannot change it. Deleting a reading takes its gains with it (`ON
DELETE CASCADE`): it could be reopened at any time, so kept gains would let it earn twice. Taking a
book out of the library deletes its readings, and their gains, the same way: nothing is raised.

### What mental arithmetic earns

`ArithmeticQuestionPersister::update` says whether the write answers the calculation right
(`answersRight`), from `isRight`'s original value: a calculation takes one answer, so it earns
once. `EarnArithmeticExperienceEventHandler` then writes the gain `ArithmeticXpEvaluator` gives it —
by the session's level, 2, 4, 7, 12 or 20, to Esprit —, linked to the calculation. The evaluator
reads what mental arithmetic earned that day, in `Europe/Paris`, and keeps within 1 000: the answer
that reaches the ceiling earns what is left, those past it nothing. A wrong answer moves nothing,
without a query. Nothing takes a gain back: an answer is never changed. The session is updated
after its calculation, in `UpdateArithmeticQuestionUseCase`: flushed first, its write would carry
the calculation's with it, and the persister would no longer see it unanswered.

### A book's readers' rating

`book.rating_average` and `book.rating_count` hold the average of every rating the book's readers
gave it, and how many they are, so the catalogue and the libraries read them instead of working
them out. `UserBookPersister` raises an event at each write: `UserBookUpdatedEvent` says whether
the rating moved (`ratingChanged`, from `rating`'s original value), `UserBookDeletedEvent` carries
the book and whether it took a rating with it (`wasRated`), both read before the write. A rating
given, changed or taken back, a book rated on creation, or one taken out with its rating, makes
`RefreshBookRatingEventHandler` read the book's ratings in one query, hand them to
`BookRatingEvaluator` for the average, and update the book; any other write moves nothing, without
a query. `BookPersister` raises nothing.

### What a habit day earns

`HabitEntryPersister` raises `HabitEntryCreatedEvent` on a new day, and `HabitEntryUpdatedEvent`
saying whether the write keeps the day (`keeps`) or unkeeps it (`unkeeps`), read from
`isCompleted`'s original value. A day kept — on creation or by `keeps` — makes
`EarnHabitExperienceEventHandler` write its gain, linked to the day: `HabitXpEvaluator` gives it,
from the run in progress (`HabitRun`), which it reads off the habit's days back to where its
planning starts (`HabitPlanningCalendar::historyStart`). On `unkeeps`, it deletes that day's gains in one statement.

### What a workout earns

A workout earns once, when it is finished: on `WorkoutUpdatedEvent` with `finishes`,
`EarnWorkoutExperienceEventHandler` writes the gains `WorkoutXpEvaluator` gives it — one per stat,
each movement's experience shared out between its stats, plus Volonté's bonus — linked to the
workout. A finished workout can still be corrected the day it was finished (`WorkoutNotFrozenConstraint`;
the use cases refuse it after with `workout_frozen`), so its experience follows it that long: a set
created, updated or deleted, a movement or a block deleted, on a finished workout, deletes its
gains in one statement and writes them again from what the tree now holds. On a workout in
progress, those events move nothing.

Deleting a workout takes back what it earned, unlike a task: `experience_gain.workout_id` is
`ON DELETE CASCADE`, and no handler is involved.

What was earned reaches the person through the `X-Experience` header on the write's answer
(`XpGainListener`, backend-architecture §6.13), never through the use case's output. How much is
earned is the evaluators' alone (backend-architecture §6.20): a handler decides when, never how
much.

It is the same whoever keeps the day: by hand, through `CompleteHabitUseCase`, or by a tracker,
through `AbstractTrackerHabitsEventHandler::keep()` — the one chain allowed (§ the rules).

### A workout's summary

`workout_summary` holds what a workout adds up to — done sets, volume, effort time, distance —
and how many personal bests it holds, so the history and the bilan read them instead of working
them out. One per workout: `RefreshWorkoutSummaryEventHandler` creates it on
`WorkoutCreatedEvent`, and works the totals out again (`WorkoutSummaryDataModelFactory`) each
time a set, a movement or a block of the workout moves.

The records of whole workouts are read off the summaries: their sets and volume are the bilan's
own. Two handlers of one event cannot count on their order, so `RefreshPersonalBestsEventHandler`
does not wait for the summary of the workout written to: it works it out again itself, in memory,
from what the request holds (`WorkoutSummaryDataModelFactory::refresh`) — the same sum off the
same tree, whichever handler runs first.

The record count is not its to keep. Two handlers of one event cannot count on their order, and
a rebuild moves the rows of other workouts than the one written to — a record taken back by an
older workout leaves the newer one. So `RefreshPersonalBestsEventHandler` recounts every workout
whose rows its rebuild wrote — `PersonalBestPersister::replace` writes only the rows that differ,
and says which — plus the workout a set, a movement or a block was removed from: their rows went
with them through the database, before the rebuild read what was left.

The workout's persisters keep the tree in step in memory — a set added to its exercise's
`sets`, a block taken out of its workout's `blocks` — before they dispatch: the summary is added
up off what the request holds. A deleted workout's summary goes with it through the database
(`ON DELETE CASCADE`); `persistDelete` detaches it from the identity map, where it would point at
a workout that is gone.

### The habits a tracker keeps

The three `Sync<Tracker>HabitsEventHandler` each work out their tracker's figure for a day — a
day's hydration total, its step count, how many workouts were finished on it — and hand it to
`AbstractTrackerHabitsEventHandler::keep()`, which keeps or unkeeps every active subscription
watching that tracker. Whether a figure keeps a day is `HabitEntryDataModelFactory`'s rule. A
tracker knows nothing of habits: it writes, and its persister says so.

**A persister keeps both sides of an association in step before it dispatches.** A handler reads
what the write left in memory as much as what it left in the database: `HydrationEntryPersister`
adds a new entry to its day's `entries`, and takes a removed one out, before the hydration
handler reads the day's total off them.

### A habit's planning, from taking it on to dropping it

A kept habit always has a planning. Taking it on raises `HabitSubscriptionCreatedEvent`, and
`CreateDefaultHabitPlanningEntryEventHandler` plans it every day from today
(`HabitPlanningEntryDataModelFactory::buildEveryDay` — a weekly rule on all seven days).

Unsubscribing deactivates the subscription rather than deleting it, so its planning entries do not
go through the database's cascade. `HabitSubscriptionPersister::update` says whether the write is
the one dropping the habit (`deactivates`) or the one taking it back up (`activates`), both read
from the original data. On `deactivates`, `DeleteHabitPlanningEntriesEventHandler` deletes that
subscription's entries in one statement; on `activates`, `CreateDefaultHabitPlanningEntryEventHandler`
plans it every day again. Any other write of the subscription moves neither.

That the last entry stays is a rule, not an event: `DeleteHabitPlanningEntryValidator` refuses it
(`HabitPlanningEntryNotLastConstraint`).

### The tasks a task entry makes

A task entry makes ordinary tasks, linked back to it and to their date (`task.planning_entry_id`,
`task.planned_date`, unique together). `SyncPlannedTasksEventHandler` makes what is due now when an
entry is created — a single date's task, today's for a recurring rule; on a change, it deletes the
entry's tasks to come (made ahead, not done) and makes what is due now again; on a delete, it
deletes the tasks to come. Which dates those are is `TaskPlanningCalendar`'s rule.

The foreign key is `ON DELETE SET NULL`: deleting the entry keeps its tasks. Once the entry is gone
they no longer point at it, so `TaskPlanningEntryDeletedEvent` carries the open tasks read before
the delete, and the persister unhooks the tasks the request had loaded, the way the database did,
before it dispatches.

The tasks of the following days are not made by an event: the daily run
(`CreatePlannedTasksCommand`, scheduled with `#[AsCronTask]`) makes them through `TaskPersister`,
which raises nothing.
