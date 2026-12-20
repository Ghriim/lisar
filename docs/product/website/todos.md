# Website · TODOs

`/todos` — the person's TODOs, the lists their tasks sit in, and everything they do to the
tasks. `/todos` shows « A faire », the default; `/todos/:id` any other. The same task list also
sits on the [dashboard](dashboard.md), across the TODOs; it is one component in both places, so
the two cannot drift apart. Filters will come to this page only.

What a task earns — by its priority, to its category's stat — is the
[Statut](status.md#a-task)'s: each root task's line shows it.

## A TODO

| Field | Note |
| --- | --- |
| title | required, 125 characters at most, **unique per account** — case and surrounding spaces aside: « Maison » and « maison  » are one |
| status | **active** or **archived** |
| default | one per account, **« A faire »** |

**Every account starts with « A faire »**, made with the account. It is the default: a task or a
planning entry that names no TODO goes there, and it comes first wherever a TODO is chosen. It
can be **renamed**, never archived nor deleted, and no other TODO can take its place.

**Every task sits in exactly one TODO.** A subtask sits in its parent's, without a choice. A root
task can be **moved** to another active TODO from its form — its subtasks go with it. Categories
are not the TODO's: they cut across the TODOs, as before.

**Archiving puts a TODO away.** Its tasks show nowhere any more — not on the dashboard, not in
the planning, not in the favourites — and nothing in it changes: no task added, ticked, edited,
starred or deleted, no renaming. The one thing it still allows is **« Réactiver »**. Archiving
also **deletes its planning**: the [planning entries](planning.md#a-task-entry) that make its
tasks go, and making it active again does not bring them back. The confirmation says so.

**Deleting a TODO deletes its tasks**, done or not, their subtasks and its planning entries. The
confirmation says it plainly, and it is final.

## What the page shows

On the right, **the list of TODOs**: titled `[ TODOS ]`, with **« Créer une TODO »** (a plus, the
main one) which asks for a title in a window. A filter — **Actives** / **Archivées** — under it:

- the active ones, « A faire » first, then **by title**: each title a link that opens it — the
  one shown is lit — followed by **what is done to the TODO itself**: **Renommer** (a pencil),
  **Archiver** (a box) and **Supprimer** (the bin, red), the last two absent on « A faire ».
  Archiving or deleting the TODO shown brings the page back to « A faire »;
- the archived ones, by title, each with **« Réactiver »** (the arrow back).

Beside it, **the TODO shown**: titled with its own title — `[ MAISON ]` — outside its card, with on
the right **Gérer les catégories** (a folder) and **Créer une tâche** (a plus, the main one, which
creates in this TODO). An archived TODO reached by its link shows « Cette
TODO est archivée : ses tâches ne s'affichent plus. » and « Réactiver ».

One card holds the TODO's tasks. Two tabs: **`Actives · {n}`** — the number of open root tasks —
and **`Terminées`**.

**A task is shown in one place only.** In the active tab:

- **« Aujourd'hui »** comes first, always: the TODO's open tasks due today and the late ones,
  whatever their category, plus those of them ticked off today, still ticked. Its heading is lit —
  a sun, the accent, an accent rule — and reads `mer. 25 nov. · retards inclus`, then on the right
  `{done} / {total}`: of its tasks, how many are done. Its lines are lit too, and each wears its category's name; a late
  one is red. **Empty, it is one line** — « Rien pour aujourd'hui. », the height of a task — not a
  tall blank.
- then **each category**, holding the rest: the tasks without a date, and the ones due later
  (« Échéance ven. 28/11 »). Its heading folds and unfolds it — open to start with — and gives
  its count; when some of its tasks sit in « Aujourd'hui », it says so on the right:
  « +1 dans Aujourd'hui ». A category with nothing left once « Aujourd'hui » has taken its tasks is
  not shown at all — no empty heading reading « 0 tâche ».

As soon as a task is due today or late it moves to « Aujourd'hui » and out of its category.
**A task ticked off today stays where it is, ticked** — in « Aujourd'hui » or in its category —
until the day turns: what was done today stays in sight. The done tab is the categories alone.

**On the dashboard** the tasks come from every active TODO, in **three tabs**: **« Favorites »**,
**« Aujourd'hui »** and **« En retard »**, « Aujourd'hui » open on arrival —
« Favorites » instead when « Aujourd'hui » is empty and « Favorites » is not.

| Tab | Holds |
| --- | --- |
| « Favorites » | the favourite tasks, whatever their date |
| « Aujourd'hui » | the tasks due today |
| « En retard » | the tasks due before today |

- **A task shows in every tab it belongs to**: a favourite due today is in « Favorites » and in
  « Aujourd'hui », a favourite late in « Favorites » and in « En retard ».
- **A task ticked off today stays in each of its tabs, ticked**, until the day turns — a late one
  included. Done before today, it leaves the dashboard: the finished tasks are on this page.
- Each tab's label carries its `{done} / {total}`: « Aujourd'hui · 2 / 5 ».
- Inside a tab, the tasks are **by category**, then by priority — the folding groups of this page.
- An empty tab says so on one line: « Aucune tâche en favori. », « Rien pour aujourd'hui. »,
  « Aucune tâche en retard. ».
- **The three tabs come from one call**, `GET /api/me/tasks/overview`, which answers every task any
  of them holds; switching tabs asks the server nothing. Which tasks those are is the API's to
  say, which tab each goes in is the page's.

## Favourites

**A root task can be starred** — the star on its line, and in its window. A subtask cannot. A
starred task shows on the dashboard until it is done, and the day it is done; **it stays starred
once done**, only the dashboard stops showing it the next day, and reopened it is back there. Starring is a write like any other: not
in an archived TODO.

**A line carries its few actions and no more**: the box on the left ticks the task off — and
unticks it — the title opens it, and on the right, after what it earns, the star stars it and the
eye opens it too, for whoever does not think to click a name. Everything else — editing, adding a subtask, deleting — lives
inside the task's own window, because those are done once in a while and ticking off is done
constantly.

A line shows, after the title, how far its subtasks have got — `1 / 2 sous-tâches` — and under it
its chips: its category (in « Aujourd'hui » only), « Priorité haute » in amber (high only — normal
and low say nothing), « En retard · 30/09 » in red, or « Échéance … ». On the right, what it
earns: `+30 XP` ([what a task earns](status.md#a-task)). Subtasks are not unfolded in the line: they
are acted on in the task's window.

**Default sort, in full**: by category first — a task without one sorts last — then by priority,
high to low, then the newest first. Ties had to break
somewhere.

**The list is not paginated.** A personal todo list is small, and a page of a list sorted by
category then priority tells you nothing useful.

## A task

| Field | Required | Note |
| --- | --- | --- |
| title | yes | the only required field |
| description | no | |
| due date | no | a calendar day, `YYYY-MM-DD`, **no time of day** |
| priority | always | one of three, highest first: Haute, Normale, Basse; Normale when left empty |
| category | no | exactly one, common or personal |
| parent task | no | present on a subtask only |
| TODO | yes | « A faire » when none is named; a subtask's is its parent's |
| favourite | no | a root task only |

**The priorities are a fixed list of three**, not reference data: *Haute*, *Normale*, *Basse*,
in that order. The API carries a code (`high`, `normal`, `low`) and the front end words it and
colours it — red, blue, grey. There is no back-office page for them: changing the list means
changing the code. **A task always has one**: created or edited without one, it gets **Normale**, applied by the
server.

**A subtask is a full task**: same fields, its own due date, priority and category. The
only thing that sets it apart is being attached to a parent — and it cannot have subtasks of its
own. One level, and one only.

**An overdue due date is not a state**, only a way of displaying one.

**A task can come from the planning**: a [task entry](planning.md#a-task-entry) makes one per
date, from its model — title, description, category — with that date as its due date and the
default priority. It is then an ordinary task: ticked off, edited, deleted by hand. It carries
no time of day; the entry's time only places the date on the planning.

## The four states

| State | How it is reached |
| --- | --- |
| to do | where everything starts |
| in progress | **derived**: at least one subtask done, but not all |
| ready to close | **derived**: every subtask done |
| done | closed **by hand**, never automatically |

The state and the `(X/Y)` count say two different things and are both worth having: the state is
the word — *in progress* — and the count is the distance. A task at `(3/4)` and one at `(1/4)` are
both *in progress*.

The two middle states **only exist for a task that has subtasks**. A task without any goes
straight from *to do* to *done*; it cannot be "started". Neither is stored, and the system never
closes anything on the person's behalf.

## What the page enforces

- **A parent cannot be closed while one of its subtasks is still open.** Closing a parent never
  closes its subtasks either: the person ticks the last one off, then closes the parent.
- Subtasks are ticked off independently of one another.
- **A subtask cannot be moved** under another parent, nor promoted to a task of its own.
- **Deleting means deleting.** No archive for a task, and a parent takes its subtasks with it.
- **Nothing changes in an archived TODO.**
- **Editing replaces the task whole.** What the form leaves out is cleared — but the priority,
  which a task always has, goes back to **Normale**.

## Reading a task, then acting on it

The eye opens the task **read-only** in a window headed *Détails de la tâche* — generic,
because the task's own title is the first field inside it. Field by field under its own heading,
**on the same grid and in the same order as the form**: the title with its state beside it, the
detail across the width, then the short fields two to a line — category and priority, then
the due date. The state carries no heading: the chip already says the word. A field is where it
was when it was filled in, so reading and editing do not ask the eye to relearn the layout. A
field with no value says so rather than disappearing — "Aucune échéance" — and the reader can
tell an empty field from a forgotten one.

Its TODO is named there, under the detail — the lines do not say it.

The actions come next, then the subtasks. The window holds five: **terminer** (or rouvrir),
**modifier**, **mettre en favori** (or retirer des favoris — a root task only), **ajouter une
sous-tâche**, **supprimer**. Editing does not open a second window:
the same one becomes the form. Deleting asks first, and says what it takes with it.

**Each subtask carries its own actions there too** — terminer, modifier, supprimer — so working
through a task's subtasks does not mean closing and reopening windows. Next to its state, each
subtask shows what it earns, as a task's line does: `+20 XP` ([what a task earns](status.md#a-task)). The list behind updates
as they are ticked off, and so does the window: it re-reads the task rather than showing what it
was when it opened.

A subtask's window offers no "add a subtask": there is one level, and one only.

## Writing a task

The form is a **modal**, opened by the `+` in the panel header — the page shows the list first —
or reached from a task's own window.

Nothing is preselected — no category, no priority — **but the TODO**: the one the page shows, or
« A faire » from the dashboard. A task always sits in one, and the one on screen is the one meant
— the exception [frontend-conventions.md §4](../../dev/frontend-conventions.md) notes. A subtask's
form has no TODO field: it sits in its parent's. The other default is the priority, **Normale**,
applied **by the server** to a payload that named none, on a creation and on an edit alike.

## Categories

Categories are not the todo list's own: they are one set the whole app sorts things into — a
habit sits in one too ([habits](habits.md#the-panel)). The task list is where the person manages
theirs, because tasks are what their own categories are for.

A task has no icon of its own: its row wears **its category's**, when that is a common one — a
personal category has none.

Two origins, one single list to choose from:

- **common categories**, managed in the back-office. They cannot be renamed or hidden; they are
  used as they are.
- **personal categories**, created here and visible to this account only. Each names **the stat
  it feeds**, required, chosen by the person ([what earns experience](status.md#a-categorys-stat)).

The person manages their own — create, change its name and its stat, delete — from a modal that
lists the common ones alongside, greyed out. Each line says the stat it feeds. The list they
choose from is the list they manage. Creating one asks its name and its stat, neither filled in
beforehand.

- A common category answers **not editable** rather than not found: it is on their screen, and
  pretending otherwise would puzzle them.
- A category **still holding tasks cannot be deleted**; they empty it first. A personal category
  holds nothing but tasks: habits only sit in common ones.
- A label only has to be unique **within what one person sees**: their own plus the common ones.
  Two accounts may each have a "Sport", and a personal "Sport" does not block a common one.

## Not in v1

- **recurrence** and **scheduling** ("do it on", as opposed to "due by"): standalone components,
  to be specified on their own and then plugged in here
- sharing or assigning a task to someone else — that comes with the friends list
- sharing a TODO with someone else
- reminders and notifications

## Open questions

- which filters and sorts the page should offer beyond the default — to be settled through use
- is a manual order, drag and drop, expected?
- how far back the completed view should go
- which timezone "overdue" is computed against: the profile stores none today
