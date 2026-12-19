# Website · Library

`/bibliotheque` — the books the person reads, has read, has given up on, or means to read. It is
the first brick of the mental side of the gamification: **reading feeds Intelligence**, the way a
workout feeds the physical stats ([Statut](status.md#a-book)).

## Books and readings

Two things, kept apart:

- **a book** belongs to a **common catalogue**, shared by everyone: its title, its author, its
  number of pages, its cover. Nobody owns it, and nobody edits it from the website. For now the
  catalogue is filled by the seed data; it will be fed by a third-party book API, and get its
  back-office page then.
- **a reading** is one person reading one book: its status, its dates, the page they are at.
  Two people reading the same book share the book, never the reading.

**A book can be read again**: reading it once more is a new reading, which earns again. The
earlier ones stay, as they were.

**The number of pages is the catalogue's**, the same for every reader of the book, whatever their
edition. It is what a reading is measured against.

## A reading's statuses

| Status | Label | What it means |
| --- | --- | --- |
| `to_read` | « À lire » | the person means to read it |
| `reading` | « En cours » | started |
| `read` | « Lu » | read to the end |
| `abandoned` | « Abandonné » | given up on, at a page the person gives |

- A reading starts **« À lire »** or **« En cours »**, as the person adds it.
- **« À lire » → « En cours »**: starting it. Its start date is that day.
- **« À lire » or « En cours » → « Lu »**: finishing it. Its end date is that day.
- **« À lire » or « En cours » → « Abandonné »**: giving up, which **asks the page it stopped
  at** — from 1 to the book's pages less one: stopping on the last page is having read it. The
  page offered is the current page, when there is one.
- **« Lu » or « Abandonné » → « En cours »**: reopening it, at any time, as a task is reopened.
  It takes back what the reading earned; finishing it again earns by what holds then.
- **A stopping page can be corrected** at any time: it is reopening and giving up again, in one
  step.
- **Deleting a reading takes back what it earned**, whatever its status.

## The current page

**A reading « En cours » carries the page the person is at**, which they update when they like:
from 0 to the book's pages. It draws the reading's progress bar, « 120 / 300 », and is the page
offered when giving up. **It earns nothing by itself**: a reading earns when it ends.

## What a reading earns

**A reading earns when it ends**, to Intelligence:

- **read**: **10 per page** of the book — a 300-page book earns 3 000;
- **abandoned**: **10 per page read**, up to its stopping page — stopped at page 120, it earns
  1 200;
- **read to the end** also earns **100 to Volonté**: finishing what one started. An abandoned
  reading does not.

Nothing is earned « À lire » or « En cours ». The rest — reopening, correcting, deleting — is
above. The details are on the [Statut](status.md#a-book)'s page.

## The page

**« Bibliothèque »** in the menu, a book icon. Four tabs, **« En cours »** open on arrival:
« En cours », « À lire », « Lus », « Abandonnés », each with its count.

- **A reading's line**: the cover (a plain placeholder without one), the title, the author, then
  by status:
  - « En cours »: the progress bar and « 120 / 300 », and the actions to update the page, finish
    it, give up;
  - « À lire »: « Commencer », and the actions to finish it or give up straight away;
  - « Lu »: its end date and what it earned, « +3 000 XP »;
  - « Abandonné »: its stopping page, « Arrêté p. 120 / 300 », its end date and what it earned.
- Each line opens the reading's details, where it can be reopened or deleted.
- **« Ajouter un livre »** opens a window searching the catalogue by title or author; the person
  picks a book and whether it goes in « À lire » or « En cours » — nothing is preselected. A book
  already « À lire » or « En cours » for them says so, and cannot be added a second time while
  that reading is open.
- Each tab lists its readings by date: the latest started, added or ended first.

## Not here yet

The third-party book API and the back-office catalogue page; genres, and a base per genre; reading
sessions and time spent; reading on the dashboard; reviews, ratings, notes or quotes; anything
shared with friends.
