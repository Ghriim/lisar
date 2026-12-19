# Website · Library

`/bibliotheque` — the books the person reads, has read, has given up on, or means to read. It is
the first brick of the mental side of the gamification: **reading feeds Intelligence**, the way a
workout feeds the physical stats ([Statut](status.md#a-book)).

## The catalogue, and the person's books

The catalogue is **common, shared by everyone**: nobody owns any of it, and nobody edits it from the
website. For now it is filled by the seed data; it will be fed by a third-party book API, and get
its back-office pages then.

| Thing | Carries |
| --- | --- |
| **an author** | its name — its own record, for an author's page and a filter to come |
| **a publisher** | its name — its own record, likewise |
| **a book** | its title, and its authors: one or more, **in the cover's order** |
| **an edition** of a book | its publisher, its ISBN, its number of pages, its cover — a book has one or more |

**A book in the person's library** links them to a book, once: the person never has the same book
twice. It carries:

- **the edition they own**, chosen as the book is added, and changeable afterwards. **Its number of
  pages is what the readings are measured against**;
- **a rating, from 1 to 10**, and **a review**, a long text — both optional, written at any time,
  and earning nothing;
- **its readings**: one or more, the latest first.

**A reading is one time through the book.** Reading it again is a new reading of the same book of
the library, which earns again; the earlier ones stay, as they were.

**Changing the edition moves nothing earned**: what a reading earned stays as it was earned. A
reading reopened then ended again counts the new edition's pages. The change is refused while a
reading « En cours » stands at a page beyond the new edition's last.

## A reading's statuses

| Status | Label | What it means |
| --- | --- | --- |
| `to_read` | « À lire » | the person means to read it |
| `reading` | « En cours » | started |
| `read` | « Lu » | read to the end |
| `abandoned` | « Abandonné » | given up on, at a page the person gives |

- A reading starts **« À lire »** or **« En cours »**, as the person adds the book or reads it again.
- **« À lire » → « En cours »**: starting it. Its start date is that day.
- **« À lire » or « En cours » → « Lu »**: finishing it. Its end date is that day.
- **« À lire » or « En cours » → « Abandonné »**: giving up, which **asks the page it stopped
  at** — from 1 to the edition's pages less one: stopping on the last page is having read it. The
  page offered is the current page, when there is one.
- **« Lu » or « Abandonné » → « En cours »**: reopening it, at any time, as a task is reopened.
  It takes back what the reading earned; finishing it again earns by what holds then.
- **A stopping page can be corrected** at any time: it is reopening and giving up again, in one
  step.
- **Reading again** comes from the book's window, once its latest reading has ended:
  « Relire » makes a new reading, « À lire » or « En cours ».
- **A reading is reopened only while no other reading of the book is open**: the book is read one
  time at once.
- **Deleting a reading takes back what it earned**, whatever its status. **The last reading of a
  book is not deleted alone**: « Retirer de la bibliothèque » takes the book out, with its readings,
  its rating and its review, and takes back what they earned.

## The current page

**A reading « En cours » carries the page the person is at**, which they update when they like:
from 0 to the edition's pages. It draws the reading's progress bar, « 120 / 300 », and is the page
offered when giving up. **It earns nothing by itself**: a reading earns when it ends.

## What a reading earns

**A reading earns when it ends**, to Intelligence:

- **read**: **10 per page** of the edition it was read in — a 300-page edition earns 3 000;
- **abandoned**: **10 per page read**, up to its stopping page — stopped at page 120, it earns
  1 200;
- **read to the end** also earns **100 to Volonté**: finishing what one started. An abandoned
  reading does not.

Nothing is earned « À lire » or « En cours ». The rest — reopening, correcting, deleting — is
above. The details are on the [Statut](status.md#a-book)'s page.

## The page

**« Bibliothèque »** in the menu, a book icon. Four tabs, **« En cours »** open on arrival:
« En cours », « À lire », « Lus », « Abandonnés », each with its count. **A book shows once, in
the tab of its open reading — a book has one at most — or else of its latest**; its other readings
are in its window.

- **A book's line**: the owned edition's cover (a plain placeholder without one), the title, the
  authors, then by the status of the reading it is shown by:
  - « En cours »: the progress bar and « 120 / 300 », and the actions to note the page, finish it,
    give up;
  - « À lire »: « Commencer », and the actions to finish it or give up straight away;
  - « Lu »: its end date and what it earned, « +3 000 XP »;
  - « Abandonné »: its stopping page, « Arrêté p. 120 / 300 », its end date and what it earned;
  - its rating, « 8 / 10 », once given.
- **The book's window** shows every field of the book and of the owned edition, the rating, the
  review, and the readings, the latest first. From there: change the edition, rate it, review it;
  reopen or delete a reading; « Relire »; « Retirer de la bibliothèque », which asks first.
- **« Ajouter un livre »** opens a window searching the catalogue by title, author or ISBN; the
  person picks a book, the edition they own, and whether it goes in « À lire » or « En cours » —
  nothing is preselected. A book already in the library says so, and is read again from its own
  window.
- Each tab lists its books by the date of the reading they are shown by: the latest started, added
  or ended first.

## Not here yet

The third-party book API and the back-office catalogue pages; the author and publisher pages and the filters by them; genres, and a base per genre; reading
sessions and time spent; reading on the dashboard; reviews, ratings, notes or quotes; anything
shared with friends.
