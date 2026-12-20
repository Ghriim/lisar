# Website · Status

`/statut` — the « Statut » window, as the System shows a hunter theirs: **a global level, and six
stats in two groups**, each with its level and how far it is from the next. It is the first
brick of the gamification — the *RPG* of *Life Is A RPG*. Tasks, habits, workouts and books earn
experience ([below](#what-earns-experience)).

## The stats

Six stats, in two groups. A group is only a heading: it has no level of its own.

| Group | Stat |
| --- | --- |
| **Physique** | Force · Endurance · Agilité |
| **Mental** | Intelligence · Esprit · Volonté |

**Any stat can be fed by anything**: a task or a habit feeds the stat of its category, whichever
group it is in — a task filed in « Sport » can feed Force. A workout feeds the stats of its
movements ([below](#a-movements-stats)), a book feeds Intelligence ([below](#a-book)). The trackers (hydration, weight, sleep, steps) feed no
stat of their own: a habit kept by a tracker counts as a habit.

**The global level is worked out on the whole experience**, the six stats added up, whatever the
domain it was earned in.

### A movement's stats

Each movement of the catalogue names **one primary physical stat, required, and up to two
secondary ones**, never the primary again ([back-office](../admin/movements.md#a-movement)).
The physical experience a movement earns is shared out:

- **the primary alone**: it takes all of it;
- **with secondaries**: the primary takes 70 %, the other 30 % is split evenly between the
  secondaries — 30 % for one, 15 % each for two.

Experience is a whole number: a secondary's share is rounded down, and what rounding leaves goes
to the primary, so that nothing is lost nor made up.

How much a movement earns in a workout is [below](#a-workout).

## What earns experience

### A category's stat

**Every category names the one stat it feeds**, any of the six, required:

- a **common category**: set in the [back-office](../admin/categories.md#a-common-category);
- a **personal category**: set by the person, when they create it and from then on
  ([TODOs](todos.md#categories)).

**Something filed in no category feeds Volonté** — doing what one said one would do, whatever it is.

### A task

**A task earns when it is done, by its priority** — which it always has: **20** low, **30**
normal, **50** high. All of it goes to its category's stat.

- **A subtask earns too, like any task**: by its own priority, to its own category's stat. Its
  parent still earns in full when it is closed.
- A task made by a [planning entry](planning.md) earns like any other.
- What it earns is shown on its line before it is done: `+30 XP`.

### A habit

**Each day a habit is kept earns 20**, to its category's stat — kept by hand or by its tracker,
**planned or not**.

**A long run earns more**, by the run's length in calendar days, from its first planned day to
the day kept — whatever the habit's rhythm:

| The run has lasted | Each day kept earns |
| --- | --- |
| less than 7 days | 20 |
| 7 days | 22 (+10 %) |
| 4 weeks (28 days) | 23 (+15 %) |
| 12 weeks (84 days) | 24 (+20 %) |

- **The day that reaches a step already earns its bonus**: the 7th day of a run earns 22.
- **A run is counted on planned days** ([planning](planning.md#a-habit-entry)): a day no entry asks
  for neither breaks it nor extends it. **A day kept unplanned earns at the run's rate** all the
  same, without extending it.
- **A broken run starts again from the first step**: the bonus is earned again as the new run
  grows.
- The run is the one the [habits panel](habits.md#the-panel) shows on each line, « série 12 j ».

### A workout

**A workout earns when it is finished**: what each of its movements earns, to that movement's
stats, and **50 to Volonté** — going to train is doing what one said one would do. Nothing is
earned while it runs; a workout abandoned earns nothing.

**Each movement of the catalogue carries an experience base**, set in the
[back-office](../admin/movements.md#a-movement). **A set earns its movement's base multiplied by
every measure the movement tracks**, read in these units:

| Measure | Read as |
| --- | --- |
| reps | reps, as typed — per side for a unilateral movement, which counts nothing twice: its base says what it is worth |
| weight | kg |
| distance | km |
| duration | minutes |

- **Distance and duration together count as distance × speed**, in km and km/h: the pace earns,
  so 10 km in 50 minutes (10 × 12 = 120) earns more than 10 km in an hour (10 × 10 = 100).
  Duration alone counts in minutes; distance alone, in km.
- **A measure at zero leaves the product rather than cancelling it**: a dip with no added load
  earns base × reps, the same dip with 10 kg earns base × reps × 10. Only the weight can be zero.
- **A set's type changes nothing**: a warm-up set earns like any other, by its measures.

A few examples:

| Movement | Base | Set | Earns |
| --- | --- | --- | --- |
| Push-up (reps) | 2 | 20 reps | 2 × 20 = 40 |
| Bench press (reps, weight) | 0.05 | 10 × 80 kg | 0.05 × 10 × 80 = 40 |
| Plank (duration) | 20 | 1:30 | 20 × 1.5 = 30 |
| Running (distance, duration) | 1 | 5 km in 30 min | 1 × 5 × 10 = 50 |

**What a movement earns in a workout is the sum of its sets, rounded down** to a whole number,
then [shared out between its stats](#a-movements-stats). The same movement twice in a workout is
two entries, each rounded on its own.

The base is the only lever: balancing one movement against another is set there, movement by
movement, and a heavy lifter earns more than a beginner on the same movement — that is the point.

**A workout's experience follows it while it can be corrected**, that is
[the day it was finished](workouts.md#a-workout) only. Every correction that day — a set added,
corrected or removed, a movement removed — takes back what the workout earned and earns it again
by what it now holds, with the bases the movements have then. From the next day on it cannot be
corrected any more, and what it earned stays. **Deleting a finished workout takes back all it
earned**, the 50 of Volonté included, whatever its day.

### A book

**A [reading](library.md) earns when it ends**, « Lu » or « Abandonné », **10 per page read to
Intelligence**:

- **read**: every page of the edition it was read in — 300 pages earn 3 000;
- **abandoned**: the pages up to the one it stopped at — stopped at page 120, it earns 1 200;
- **heard, in audio**: 80 % of what its theoretical pages — the book's on paper, carried by the
  audio edition — earn, or with none known 4 per minute, in proportion to the time heard when abandoned;
- **read to the end also earns 100 to Volonté**, on paper as in audio; an abandoned reading does
  not.

The order of magnitude is the workouts': a 300-page book is about five and a half hours of
reading, and a workout earns some 600 to 1 000 for an hour. A single base for every book is a
first version: a modifier per genre may come, carried by the book's **primary genre** only — its
secondary genres classify it, and earn nothing ([Library](library.md#the-catalogue-and-the-persons-books)).

**A reading's experience follows it at any time**, as a task's does: reopening it takes back what
it earned, correcting its stopping page earns it again by the new page, ending it again earns by
what holds then. **Deleting a reading takes back what it earned**, as deleting a workout does.

### What was earned stays as it was earned

**Experience is fixed when it is earned.** Changing a done task's priority or category, or a
category's stat, or a movement's base or stats, moves nothing already earned — but for
[a workout still being corrected](#a-workout), which earns again. Taking the action back takes back exactly what it
earned; doing it again earns by what holds then. **Deleting is not taking back**: a done task
deleted, or a TODO deleted with its tasks, keeps what it earned. A workout is the exception:
deleting it takes back what it earned, and so does a reading.

## Levels

**Everyone starts at level 1, with 0 XP.** Going from level N to level N + 1 takes **50 × N²**
experience: 50 for level 2, 200 more for level 3, 450 more for level 4 — 14 250 in all to reach
level 10. The pace slows as one climbs.

**The same curve holds for every stat and for the global level.** The global level adds up six
stats' experience, so it climbs higher than any one of them: that is expected.

**Experience follows what earned it.** An action taken back — a task reopened, a habit unticked, a
workout corrected or deleted — takes its experience back with it, levels included: a level can come down that way, and only that
way. There is no penalty: a slot missed or a task overdue costs nothing.

## The window

- At the top, **the global level**, the experience gathered, and a bar towards the next level
  with what is left to earn (« 120 / 200 XP »).
- Below, **Physique** then **Mental**, each with its three stats: the stat's name, its level, and
  its bar towards the next.

Nothing on it is clickable for now: it is read, not acted on.

## Level up

**Going up a level is announced by the System**, at the moment the experience is earned, on
whatever screen the person is: a message in the System's voice — « [Niveau supérieur] Force 5 → 6 »,
or « [Niveau supérieur] Niveau 12 » for the global level. It closes by itself, or by hand. A
level lost when an action is taken back is not announced.

Every write of the person is answered with where their experience stands — global level,
experience gathered, how much of it counts towards the next level and what that level takes —
whatever the write was: completing a task, ticking a habit, a tracker keeping one, or none of
those. The front end compares it with what it shows: when it moved, it re-reads the status, so
the levels and bars on screen follow at once, on any screen.

When the re-read status stands higher — the global level or any stat — each level gained is one
message, the global level first, then the stats in the window's order. A message closes after six
seconds, or by its cross.

## Its entry

The menu no longer carries the level. The [dashboard](dashboard.md)'s status card shows it, and
opens `/statut`: that card is the window's only entry.

## Not here yet

Penalties, a stat for the
trackers, levels per group, titles, ranks or rewards attached to a level, and any history of
what was earned.
