# Work in progress — handoff note

Snapshot taken on 2026-10-23, to resume work from another machine. Claude's memory lives in
`~/.claude/` on the machine where it was written and does not travel with the repository: what it
held that the repository does not already say is copied below. Update this page, or delete it,
once it is stale.

## Where things stand

Updated on 2026-12-10.

- Domains delivered, back and front: user accounts and sessions, todo list, trackers (hydration,
  weight, sleep, steps), habits, workouts, routines (`docs/product/website/routines.md`) and
  personal bests. Each website and admin screen has its page under `docs/product/`.
- Routines, website side, built and type-checked but **not yet tried by hand in a browser**.
- **Current stream: planning** (`docs/product/website/planning.md`) — three kinds of planning
  entry, training, task and habit, one data model each, sharing one schedule shape.
  1. **Done**: the date engine `Domain/Planning/PlanningRule` (once, weekly every N weeks, N-th
     weekday of the month, fixed day of the month).
  2. **Done**: training entries, back and front — `TrainingPlanningEntryDataModel`,
     `/api/me/planning/trainings`, the `/planning` week page (`components/WeekCalendar`,
     `features/planning/`). A slot is kept by a workout of its routine started that day, read
     from the workouts, never stored. Not yet tried by hand in a browser.
  3. **Done**: habit entries, back and front — `HabitPlanningEntryDataModel` (hangs off the
     subscription), `/api/me/planning/habits`, the plus asking the kind, the habits panel dimming the
     days not planned (`HabitDayDataOutput::isPlanned`). States are read from the habit's days
     (`HabitPlanningCalendar`), never stored; unsubscribing deletes the entries through
     `HabitSubscriptionUpdatedEvent`. No run is counted anywhere yet: "a run counts planned days
     only" is for the gamification to apply. Not yet tried by hand in a browser.
  4. **Done**: task entries, back and front — `TaskPlanningEntryDataModel` (a task model on a
     rule), `/api/me/planning/tasks`, tasks linked back to their entry and date
     (`TaskDataModel::$planningEntry`, `$plannedDate`). A single date's task, or today's, is made
     on write (`SyncPlannedTasksEventHandler`); the next days' by the nightly
     `lisar:planning:create-tasks` (`#[AsCronTask]`, run by the `worker` container through
     symfony/scheduler on Messenger). The entry's time is the planning's only: the task has no
     time of day. Not yet tried by hand in a browser.
- **Current stream: gamification** (`docs/product/website/status.md`), built simple first.
  1. **Done**: the structure, at zero — six stats in two groups (`StatRegistry`), the level curve
     50 × N² (`LevelCurve`), the experience gains journal (`ExperienceGainDataModel`, seeded for
     Alice in dev), `GET /api/me/status`, the `/statut` window and the level under « LISAR » in the
     menu; a movement's primary stat and up to two secondary ones, in the back-office, and their
     70/30 split (`MovementExperienceSplit`, not used yet). Not yet tried by hand in a browser.
  2. **Done**: tasks and habits earn (spec in `status.md`, settled on 2026-12-10). A category names
     its stat; a gain points at its source (`experience_gain.task_id` / `habit_entry_id`);
     `EarnTaskExperienceEventHandler` and `EarnHabitExperienceEventHandler` write and take back the
     gains; how much is worked out by `TaskXpEvaluator` and `HabitXpEvaluator` (backend-architecture
     §6.20, settled with the user on 2026-12-13: every XP computation lives in a
     `<Source>XpEvaluator`). Task lines show `+N XP`, habit lines
     their run. Not yet tried by hand in a browser.
  3. **Done**: every write under `/api/me/` answers with an `X-Experience` header, the global
     progress after it (`XpGainListener`, settled with the user on 2026-12-10, replacing the
     `X-Level-Ups` idea); the website re-reads the status when it moved (`useExperienceSync`).
     Each level gained, global or a stat's, is announced by a `SystemNotices` message, from the
     status before and after (`levelUpsBetween`). Not yet tried by hand in a browser.
  4. **Done**: workouts earn (spec in `status.md` « A workout », settled with the user on
     2026-12-13). Each movement carries an `experienceBase` (back-office); a done set earns it ×
     every tracked measure (kg, km, minutes; distance × speed for distance and duration), each
     movement entry rounded down, then split 70/30 (`MovementExperienceSplit`); +50 Volonté on
     finishing. `WorkoutXpEvaluator`, `EarnWorkoutExperienceEventHandler`. A finished workout is
     frozen from the next day (`WorkoutFreeze`, `workout_frozen`, `isFrozen` on its output): until
     then a correction earns again; deleting it takes back its gains (`ON DELETE CASCADE`). Every
     movement's base is 1 until the catalogue is tuned. Not yet tried by hand in a browser.
- The schedule fields are repeated on each entry data model (no Embeddable: that would be a new
  kind of component, not approved). `PlanningScheduleDataInput` / `PlanningScheduleDataOutput`
  are the shared shapes; `PlanningEntryDataModelFactory::applySchedule`,
  `PlanningScheduleOutputFactory` and `PlanningRule::datesOf` take any kind of entry (union type).

## Current stream: cleaning up `Domain/`

Started on 2026-12-14. The root of `Domain/` holds technical folders only (backend-architecture
§4); the business folders that were there are emptied one by one, each class reviewed with the
user and moved to a kind that already exists or to a new one they approved (`ContractGateway`,
value objects, evaluators).

- **Done**: `User/`, `Todo/`, `Tracking/`, `Training/`, `Gamification/`.
- **Left**: `Planning/`.
- **Once `Domain/` is clean, to settle with the user**:
  - `WorkoutDataModelFactory::movementsLeftOutOfRoutine()`, and every similar case: a public
    method on a factory that is neither `buildOne()` nor `buildMany()` (§6.9).
  - Where a domain service lives (§6.17), now that `Domain/<Perimeter>/` is going.
  - The methods still on DTOs (§6.0): `TaskDataModel::getOpenSubtasks()`, the workout data
    models' `countSets()`, `movements()`…, `MovementDataModel::isOffered()`, a few DataInputs.

## Dashboard v2 — slots waiting for data

The dashboard v2 (`docs/design/dashboard-v2-spec.md`) shows a few values the API does not have
yet. Each one has its slot in one place, rendered « — » until it is wired:

- the player's title: `features/status/playerTitle.ts`.
- what a task earns: `features/tasks/taskExperience.ts` (`+— XP` on each line).
- a habit's run: `features/habits/habitStreak.ts` (« série — » on each line).

- a week's sleep: `features/sleep/sleepWeekAverage.ts` (« Moy. 7 j — » under the sleep tracker).
- a week's weight: `features/weight/weightWeekTrend.ts` (« 7 j — » under the weight tracker).

Each tracker's **« ⋯ »** menu lists « Historique » and « Réglages », whose screens are still to be
built. Meanwhile the items only close the menu — except hydration's « Réglages », which opens the
day's drinks (`HydrationPanel`).

## Next steps

1. Try the planning by hand in a browser, the three kinds together.
2. The mental side of the gamification, started with the [library](../product/website/library.md):
   books and readings, earning to Intelligence when a reading ends; audio editions; the
   catalogue classified by genres (a primary one, for a future experience modifier, and
   secondary ones), series and publishers' collections, a book's readers' rating beside one's own
   (2026-12-20), « Envie » for a book wanted and the person's own shelves (2026-12-20); what Goodreads and Babelio have that lisar lacks is in
   [library-benchmark.md](../product/library-benchmark.md). Still to come for it: the
   third-party book API feeding the catalogue (Open Library first, Google Books as a fallback;
   for audio editions Audnexus, by ASIN, the only open source of durations and narrators),
   and the catalogue's back-office page with it. Then the three others the user kept: mental
   training (mental arithmetic, puzzles, sudoku), the journal, flashcard revision.
3. Then, to settle with the user: the gamification's gains (above), filters on
   `/todo`, routines shared from the back-office, filtering the planning by kind.

## Context Claude needs that the repository does not hold

- **lisar = *Life Is A RPG***: gamification of daily life (todo list, workouts, trackers, habits,
  task planning).
- **Claude plays Product Owner**: the user wants to be *interviewed* to define features, in small
  batches of targeted questions, and decides. Never hand over a ready-made spec.
- **Iterative, one domain at a time**: interview → page in `docs/product/` → development → next
  domain. A domain is not coded before its product page exists.
- **Documentation in English** (file names too), even when the conversation is in French;
  `docs/` is fed as features land, not afterwards.
- **Never edit Symfony skeleton files** (`src/Kernel.php`, `tests/bootstrap.php`,
  `public/index.php`, Flex recipe files): configure the tool instead (`excludePaths` in
  `phpstan.neon`, `notPath()` in `.php-cs-fixer.dist.php`).
- `AGENTS.md` from the Flex recipe was deleted on purpose: `docs/dev/architecture/backend-architecture.md`
  is the only code convention. Do not bring it back.
- **Website visual direction**: the "System" from *Solo Leveling* — very dark blue background,
  light high-contrast text, one electric cyan for everything interactive, bevelled panels, small
  monospace capitals for the System's voice. Palette only in `frontend/website/src/styles/tokens.css`;
  reuse `SystemPanel`, `Field` and `styles/global.css`. The user said "we'll adjust": it may evolve,
  but is not to be reinvented per screen.
- **Website UI in French**; code, comments, docs and API error codes in English. Error wording only
  in each front's `src/api/violations.ts`.
