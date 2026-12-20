# Front-end conventions

What holds across both front ends, `frontend/website` and `frontend/admin`. Anything specific to
one of them lives in its own README.

## 1. Buttons

- **A button is labelled with a verb, and with the verb alone.** `Créer`, `Enregistrer`,
  `Annuler`, `Se déconnecter` — never `Nouvelle tâche`, never `Déconnexion`, never
  `Accepter la tâche`. A button is an action, and its label is that action.
- **A pending button keeps its verb** and adds an ellipsis: `Entrer` becomes `Entrer…`, not
  `Connexion…`. The label must not change identity halfway through a click.
## 1.1 An icon says what it does, before it is clicked

**Every icon-only control shows a tooltip on hover**, and on keyboard focus. This holds
everywhere, not just in a list: an icon is a guess until it is named, and a person should never
have to click one to find out.

The tooltip carries **the verb alone** — `Terminer`, `Consulter`, `Supprimer`. What the action
applies to goes into the spoken label instead: `IconButton` takes `label` for the tooltip and an
optional `subject`, and assembles `Terminer « Ranger le garage »` for a screen reader. Short to
look at, complete to listen to.

The website draws its own tooltip rather than using the native `title` attribute, which arrives a
second late and in the browser's chrome instead of the System's. It is the `Tooltip` component,
and nothing else: it is drawn on `document.body` and placed against the window, because a card
cuts its corner with a `clip-path` and a window scrolls, and either clips anything drawn inside
it. It opens above its host, underneath when there is no room above, and never past the edge of
the window. The folded side menu keeps its own tooltip, to the right, since nothing clips it.
The back-office uses Ant's
`Tooltip` the day it gains an icon-only control; it has none today, its buttons carry words.

### The icons, and what each one means

Icons come from **lucide-react** on both fronts. An icon means one thing across the whole
app — the same action never wears two faces, and two actions never wear the same one.

| Icon | Action | Note |
| --- | --- | --- |
| `Star` | mettre en favori, retirer des favoris | a toggle: `IconButton` `pressed`, filled while on, with `aria-pressed` |
| `Sun` | — | not an action: marks « Aujourd'hui » in the task list |
| `Archive` | archiver | puts a TODO away; asks first |
| `Check` | terminer, cocher | a box ticked and unticked by the same gesture is `CheckToggle`, with `aria-pressed` |
| `RotateCcw` | rouvrir, réactiver | the undo of `Check`, and of `Archive` |
| `Eye` | consulter | opens something read-only |
| `Ban` | abandonner | gives a reading up, at the page it stopped at — which ends it and earns; it is reopened with `RotateCcw` |
| `BookMinus` | retirer de la bibliothèque | takes a book out of the library with its readings; **always `variant="danger"`**, and asks first |
| `Play` | reprendre, démarrer | goes back to something under way, or starts it from its blueprint — a workout from a routine |
| `Repeat` | refaire | starts something new laid out like a past one — a workout done again |
| `Copy` | dupliquer | makes a second one of the same, to change on its own — a routine copied |
| `Pencil` | modifier, noter, renommer | noter: the day's value of a tracker, sleep or weight, written in its window; renommer: a shelf, in « Gérer les étagères » |
| `Plus` | créer, ajouter, suivre | suivre: take a habit of the catalogue on |
| `Minus` | retirer | drop a habit one keeps — its history stays; always `variant="danger"` |
| `Settings2` | gérer | opens what is set up around a thing — the habits to keep, the library's shelves |
| `PackageCheck` | avoir | a book wanted is had: « Je l'ai » moves its reading « Envie » to « À lire » |
| `Ellipsis` | options | not an action: opens a menu (`MenuButton`) of what lies around a thing — a tracker's « Historique », « Réglages » |
| `CalendarDays` | planifier | unfolds the planning of one thing — a habit's days, in « Gérer les habitudes » |
| `BookOpen` | — | not an action: a book with no cover, in the library; and the library's entry in the menu |
| `Calculator` | — | not an action: the entry of mental arithmetic in the menu |
| `Lock` | — | not an action: a level of mental arithmetic not open yet, beside what opens it |
| `RefreshCw` | — | not an action: marks a habit a tracker keeps, « Validée automatiquement » |
| `Calendar` | voir le planning | a link (`IconLink`) to the planning page, not an action |
| `Trash2` | supprimer | **always `variant="danger"`**, red from the start |
| `X` | fermer | **closing only** — never deleting |
| `ChevronRight` / `ChevronDown` | déplier / replier | carries `aria-expanded` |
| `ArrowUp` / `ArrowDown` | monter / descendre | moves a thing one place in a list the person orders |
| `ArrowLeft` / `ArrowRight` | page précédente / suivante | |

The last two rows are the ones worth spelling out. A cross that deletes sits a few pixels
from a cross that closes, and the difference is discovered by clicking. So the bin deletes,
the cross closes, and nothing else does either.

**A destructive icon is red from the start**, not on hover: an action that cannot be undone
announces itself before it is reached, otherwise it looks like every other icon until it is
too late.

**A tracker's one button** (`IconButton` `hero`, 60 px) is the exception that keeps the rule: it
wears the tracker's own thing drawn large — a glass, footprints, a bed, a scale — and the action
rides on its corner as a `badge`, from this table: `Plus` to add, `Pencil` to note. The badge is
the verb; the big icon only says what the card is about.

### An icon that is not an action

A **scale** is drawn with icons too — the five faces of the sleep mood — and those are not
actions: they name a value, not a verb, so the verb rule above does not apply to them. Everything
else does. Each level still carries a tooltip and a spoken label (`Bon réveil`), because an
unlabelled face is a guess exactly like an unlabelled verb.

Such a scale belongs in `RatingField`, not in the feature that happens to need it first: picking
one level out of five, drawn as icons, with nothing chosen until someone chooses and a second
click taking the choice back. The faces themselves stay with the feature — the component knows
about levels, not about sleep.

## 2. Form actions

Every form ends with the same block, `FormActions`:

- **centred**, never pushed to one edge;
- **cancel first, then the verb that commits**, always in that order, so nobody has to read the
  buttons to know which is which;
- cancel is quiet, the committing verb carries the accent.

```tsx
<FormActions>
    <button type="button" className="button button-quiet" onClick={onDone}>Annuler</button>
    <button type="submit" className="button" disabled={pending}>Créer</button>
</FormActions>
```

## 2.1 Required fields

**A required field carries an asterisk after its label; an optional field says nothing.** No
label ends in "(facultatif)", no placeholder reads "Facultatif". The asterisk is explained once,
by a legend on the first line of the form: `* Champ obligatoire`.

- A field is marked required when the **server** refuses the payload without it — the
  validator is the source of truth, not a guess about what is usually filled in.
- A field required only under a condition the form can see — a measure the movement tracks, the
  days a weekly rule reads — is marked when it is shown. A condition the form cannot see (a load
  required only once the workout is finished) is not marked.
- A form with no required field has no legend and no asterisk.

On both fronts this is one prop, **`isMandatory`**, on every field component, and nothing else:
it draws the asterisk, and the field tells the `Form` around it that it is there. `Form` counts
the mandatory fields on screen and opens on the legend while there is at least one — a field that
shows only under a condition brings the legend with it. No screen writes the legend by hand.

On the website `isMandatory` also sets the native `required`; in the back-office it adds Ant's
`required` rule. Either way the server stays the one that decides.

## 3. Modals, and what cannot be undone

**An action that cannot be undone asks first.** Deleting a task takes its subtasks with it
and says so in the question; deleting a category says it is final. The website asks with
`ConfirmDialog`, the back-office with `ConfirmButton`; both word their buttons the same way.

The line is **what cannot be recreated in one gesture**, not what writes to the database.
Removing a hydration entry logged by mistake asks nothing: it is re-added with a single tap, and
a confirmation on every mis-tap would make correcting one worse than making it. A task, its
subtasks and a category are not retyped in a gesture, so they ask.


A form that is not the point of the screen opens in a modal, never inline: the screen shows its
content, and the form arrives over it.

- the page behind **blurs**, and does not scroll;
- **three ways out, all equivalent**: the cross at the top right of the window, a click outside
  it, and `Escape`. Cancel does the same thing;
- a click that *started* inside the window and ended outside does not close it, so dragging a
  selection out of a field is harmless;
- the window is mounted only while it is open, which is what resets the form between two uses.
- **its title and its cross are inside the window, and stay put**: only what is under them scrolls;
- a window whose content changes height as one types — a list filtered by a search, the movements
  of « Ajouter un exercice » — is **`tall`**: one fixed height from the start, so it does not jump
  about. Its form marks the one part that grows with `.modal-scroll`, and only that part scrolls:
  the search above it and the buttons below stay where they are.

## 3.1 Reading before writing

A window that shows a thing lists **every** field it has, filled in or not, each under its own
heading. A missing value says so — "Aucune échéance", in italics and dimmed — rather than
being left out: a reader who does not see the field cannot tell whether there is no value or
whether the app forgot one. `DefinitionList` does this on the website.

## 3.2 What the System announces, unasked

Something the person did not ask about but must hear — a level gained — arrives as a
**`SystemNotices`** message (website): stacked in the bottom-right corner, over whatever screen
is open, its label inside the card (« [ Niveau supérieur ] »), the text in the System's font.
It asks nothing and blocks nothing: it **closes by itself** after six seconds, or by hand with its
cross (« Fermer »), and a screen reader reads it as it arrives. An error is never one: it stays on
the screen that made it, as an `Alert`.

## 4. Nothing is selected by default

A creation form starts empty: no category, no preselected option in a list. Where a
default exists — the task priority — it is the **server** that applies it, once, on a payload
that named none. A front end never guesses on the person's behalf.

**Three exceptions, and only three.** The first: a field that records a **measurement** opens on the last value
measured — the weight field is prefilled with the last known weight. It is not a guess among
options, it is the same quantity measured again: a weight moves by hundreds of grams, so the
previous number is almost the next one and retyping it in full is work for nothing. The test for
the exception is whether the field has a *previous value of its own* rather than a *likely
choice*; a category does not, and stays empty.

The second, decided by the product owner: the **rule of a planning entry** opens on « Tous les
jours ». It is what most plans are — and what every habit starts with — so the form offers it first
and has it chosen; any other rule is one change away.

The third, decided by the product owner too: **the TODO of a task or of a task planning entry**
opens on the one meant — on a TODO's page, that TODO; from the dashboard and the planning, « A
faire », the default. A task always sits in one, so the field is never empty, and the one on
screen is the one the person is filling. The lists offer « A faire » first.

## 4.1 An active/inactive filter

A list that can be filtered on whether its rows are active always offers the same three
choices, **in this order: active, inactive, all** — `Actifs / Inactifs / Tous`, agreed with the
noun (`Actives / Inactives / Toutes` for habits). **It opens on active only**: what is live is
what a screen is usually for, and the retired rows are one click away rather than in the way.

This is not a preselected *choice* in the sense of §4 — nothing is submitted on anyone's behalf,
it is only which rows are shown first.

In the back-office this is **`ActiveFilter`**, with its state from **`useActiveFilter()`**, and
nothing else: the order, the labels (`gender="feminine"` for the second set) and the default live
there, so a screen cannot get them wrong. The hook also hands back `isActive`, the API's reading
of it — `undefined` for all.

## 4.2 Any other filter

Every other list filter opens **empty, meaning no filter**, and a cross takes it back there — a load
filter offers `Avec charge / Sans charge`, and choosing neither is the whole list. In the
back-office this is **`FilterSelect`**; it sits in `ListToolbar` after the active filter, and several
of them combine.

## 5. A page draws with components, never with the library

Both front ends keep everything they draw with in `src/components/`, re-exported from one
`index.ts`. The rule is deliberately checkable with a `grep`:

- **no page imports `antd`** — only `src/components/` does, plus `main.tsx` where the theme is
  configured. A screen reads in the vocabulary of the product, not of a widget set.
- **no page writes a `<form>`, a `<button>`, an `<input>`, a `<select>` or a layout class by
  hand** on the website. `Form`, the `…Field` components, `Button`, `IconButton`, `Row`,
  `Stack`, `FormGrid` exist for that.

### 5.1 Where a component lives

`src/components/` is sorted by what a component is for, the same way on both fronts:

| Folder | Holds | Website | Back-office |
| --- | --- | --- | --- |
| `Button/` | what is clicked to act, confirmation included | `Button`, `IconButton`, `CheckToggle`, `TextButton`, `MenuButton` | `Button`, `ConfirmButton` |
| `Form/` | `Form`, **one component per kind of field**, `FormActions` | `TextField`, `NumberField`, `DecimalField`, `DurationField`, `DateField`, `TimeField`, `EmailField`, `PasswordField`, `TextAreaField`, `SelectField`, `ChoiceField`, `RatingField`, `FormGrid`, `useViolations` | `TextField`, `NumberField`, `EmailField`, `PasswordField`, `TextAreaField`, `SelectField`, `SwitchField`, `TextArea` |
| `List/` | a list of things, and what filters it | `DataList`, `ListItem`, `DefinitionList`, `FoldGroup` | `DataTable`, `ItemList`, `DescriptionList`, `ListToolbar`, `ActiveFilter`, `FilterSelect`, `useActiveFilter` |
| `Modal/` | what opens over the screen | `Modal`, `ConfirmDialog` | `FormModal` (a `Form` shown in a window), `DetailDrawer` |
| `Navigation/` | what leads somewhere else | `SideNav`, `Tabs`, `LinkChip`, `IconLink` | `SideMenu`, `LinkText` |
| root | what fits none of these | chips, feedback, layout, shells, panels, cards of a section (`TitledCard`), section titles (`SectionHeading`), progress bars (`ProgressBar`, `SegmentedBar`) | shells, badges, feedback, layout, text, icons |

**A titled card is a section of its screen** (website): `SystemPanel` with a `title` draws the
title above the card, `[ PLANNING ]`, with its `actions` on the right — the same line as
`SectionHeading` on the dashboard. A heading's icon buttons are `large` (44 px), the section's main
action in the `primary` variant. Only a box that stands alone keeps its title inside, with
`titleInside`: a window (`Modal`) and the sign-in and sign-up cards. Outside the section and
sub-section titles, nothing is written in spaced capitals: labels, notes, chips and alerts are in
Inter; JetBrains Mono is kept for titles, numbers and hours.

A field component takes a `label`, `isMandatory`, its value and what changes it — bound by `name`
in the back-office, controlled on the website — and draws its label, asterisk and errors through
the same frame as every other. A new kind of value gets a new `…Field`, not an input written in a
screen. A component whose folder is not obvious is asked about before it is filed.

The point is not purity. It is that a decision — what a destructive action looks like, where a
form's buttons sit, how a date is written — gets made once and stays made. When Ant renames a
prop or the System gains a colour, one file changes.

Some components exist because a *shape* recurs, not a widget: `DataList` and `ListItem` on the
website draw any list of things — a row with an accent, a title, a progress note, a line of
chips, an action cluster, and children it folds away. They know nothing about tasks, and their
CSS says so: `.list-item`, not `.task`. The task list and the category manager are both built
on them, which is what proves it.

Two components carry a rule in their type rather than in a comment:

- `IconButton` **requires** a `label`. An icon says nothing to a screen reader, and this is the
  only text it will ever get.
- `ConfirmButton` and `ConfirmDialog` own the wording of their two buttons, so no screen
  invents its own way of saying "Annuler".

Icons come from **lucide-react** on both fronts — the same set, so an action that means the
same thing looks the same in both.

## 6. Error wording belongs to the front end

The API answers with snake_case error codes, never sentences. Each front end words them its own
way, in one file (`src/api/violations.ts` on the website). Nothing else in the app writes an
error message.
