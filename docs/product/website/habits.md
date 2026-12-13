# Website · Habits

A panel on the dashboard: the habits the person has taken on, each with the last week at a glance
and — when it is theirs to tick — a button to mark today done.

Habits are not tasks. A task is done once and gone; a habit is never done, it is kept, one day
at a time, and what matters is the run of days, not a finish line. It is closer to the trackers
beside it than to the list below: a per-day record against a recurring intent.

## Subscribing

The habits themselves are a **catalogue an administrator maintains** (see the back-office page).
The person does not create habits yet — they **subscribe** to the ones they want to keep, from the
[habit catalogue](habit-catalog.md) page, and unsubscribe from the ones they drop.

### « Gérer les habitudes »

The window opened off the panel (`Settings2`) lists **every habit the person keeps** — planned
today or not, unlike the panel — **under its category** (flat while none has one). It is tall and
fixed: **« Voir toutes les habitudes »** sits on top, a link to the catalogue page, and only the
list under it scrolls. With nothing kept, it says « Aucune habitude suivie pour le moment. ».

Each kept habit is **the same line as on the catalogue page**: its name; the stat it feeds and how
it is kept — **« Manuel »** or **« Automatique »** — as chips; dimmed after the name, **the days it
counts** (« Lun, mer, ven ») and **its run** (« série 12 j »); on the right, **today's tick** — the
panel's, the same box, absent on a tracker-fed habit which wears « Validée automatiquement »
instead — then « Planifier » and « Retirer »; and under it, across the full width, **its last seven
days**, drawn as on the panel. Ticking it there ticks it on the panel too, and the other way round.

**A habit's planning is managed from that line**, here or on the catalogue page. A kept habit
carries **« Planifier »** (a calendar), which unfolds under its line its entries one per line, each
to change (the pencil) or delete (the bin — absent on the last one: a kept habit always has a
planning), and « Ajouter » for another. The form is the planning page's, the habit already chosen.
Dropping it is the **minus**, red (« Retirer »).

Unsubscribing **keeps the history**: it stops the habit appearing in the list and stops its run
counting, but the days already kept are not erased — the day habits earn experience, a dropped-then-resumed
habit must not have had its past wiped.

## The panel

**Only the habits planned for today are listed** — the ones planned today, and those with no
planning at all, which count every day. A habit whose planning skips today — « Lire » on Monday,
Wednesday and Friday, on a Thursday — is not on the panel that day; it is still in the catalogue
and on the planning. Which habits these are is the API's to say: the panel reads
`GET /api/me/habits/today`, never the whole list. When none is planned today, the panel says
« Aucune habitude prévue aujourd’hui. ».

**The ones still to do today come first**, those kept after, each group by name. Ticking a habit
sends it below the ones still to do; unticking it brings it back up. The order is the API's too.

**The list is as tall as five habits**, whatever their number — fewer leave the space empty —
and **scrolls beyond five**, the card itself keeping its height. Every box is the same height for
that: its name and what it counts are one line each, cut short with « … » when too long.

The habits are **one flat list**, without category headings: a habit's category is the small icon
on its line. A habit's category is the catalogue's — a common one, set in the back-office — and the
person does not change it.

The section is titled `[ HABITUDES ]`, outside its card, with **« Gérer les habitudes »** on the
right, which opens the catalogue.

One box per subscribed habit, in two parts: on top, the name with what it counts under it on the
left and its tick on the right; below, across the full width, **its last seven days**.

- **its name**, with its category's **small icon** just before it on the same line — the category's
  label is not shown, the icon names it on hover; a habit without a category has none;
- under it, dimmed, **the days it counts**, short — « Lun, mer, ven », « Tous les jours », several
  entries one after the other — then **its run**, in calendar days: « série 12 j », « série 0 j »
  without one ([how a run is counted](status.md#a-habit)). Every kept habit has a planning
  ([planning](planning.md#a-habit-entry)): taken on, it counts every day;
- **the last seven days, today always last**, oldest on the left: each day's initial (L, M, J…),
  today's in the accent, over a 22px dot —

  | The day | Its dot |
  | --- | --- |
  | kept (planned or not) | a filled disc, the accent |
  | missed | a red circle with a small cross |
  | today, planned, still to do | an accent circle, 2px, with a glow |
  | not planned | a short dash |

- **« Valider aujourd'hui »**, and only when the habit is **manual**: a box, outlined in the accent,
  filled with a dark check once today is kept. The same box unticks it. Ticking it fills today's dot.

A habit **fed by a tracker** carries no box: in its place, a dashed square with a sync icon —
« Validée automatiquement » on hover, not a control. It is kept on its own the moment the tracker
it watches crosses its mark (10000 steps, 1500 mL, one workout finished); its week fills in by the
tracker rather than by a tap. Deleting the day's only finished workout unkeeps the day again.

## The rules

- **The current day, and nothing else.** A habit is kept for the day in progress; a day missed is
  missed, and no past circle can be filled in after the fact. The back end never names a day.
- **A day starts at midnight in `Europe/Paris`**, for everyone — the placeholder every tracker
  shares.
- **Keeping is binary.** Today is kept or it is not; there is no half. A habit whose progress is a
  quantity — a count toward a target — is fed by a tracker, not typed here. (Typing a count by
  hand is a later addition; the model allows it, the screen does not offer it yet.)
- **Only what you subscribed to shows.** The list is the person's own habits, not the catalogue;
  the catalogue is its own page, [`/habitudes`](habit-catalog.md).

## Not in v1

- creating one's own habits (the catalogue is admin-only for now);
- "N times a week" habits (which days a habit counts is set on the [planning](planning.md#a-habit-entry),
  every day by default);
- typing a manual count toward a target;
- what a kept day earns and the bonus of a long run are the [Statut](status.md#a-habit)'s.

## Midnight, with the page still open

As with the trackers, **no request names a day**: keeping a habit lands on the day the server
counts as in progress. The whole page goes stale when the day turns and reloads itself — the habit
panel inherits that watch, it does not add its own.
