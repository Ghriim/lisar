# Website · Library

`/bibliotheque` — the books the person reads, has read, has given up on, means to read, or wants. It is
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
| **a narrator** | its name — its own record, likewise; an author who reads their own book has one too |
| **a genre** | its name — « Science-fiction », « Histoire », « Jeunesse » |
| **a series** | its name — a saga, a cycle: « Harry Potter », « Le Cycle de Dune » |
| **a collection** of a publisher | its name — « Folio » at Gallimard, « 10 choses que vous aimeriez savoir sur… » at Quanto |
| **a book** | its title, its authors: one or more, **in the cover's order**; its genres; its series |
| **an edition** of a book | its format, its publisher, its collection, its ISBN, its cover, and its length — a book has one or more |

**A book has one primary genre, and secondary ones.** The **primary genre** is what it will earn
by: each genre is to carry its experience modifier, and only the primary one counts. The
**secondary genres** — none, one or several, never the primary one again — classify it, to sort
and search by, and earn nothing. Either may be unknown to the catalogue. Le Petit Prince is a
« Conte », and « Jeunesse » and « Philosophie » besides.

**A series groups books, a collection groups editions.** A book belongs to one series at most, at
its **volume number** — Harry Potter, tome 3 —, which is left out when the series is not numbered.
A collection is its publisher's, and holds editions, not books: L'Étranger is n° 2 of Folio, and
not its edition in the Blanche; an edition is in one collection at most, at **its number** there,
left out likewise.

**An edition is on paper or audio.** A print edition is measured **in pages**. An audio edition is
measured **in minutes**, has its **narrators** — one or more, in the credits' order — and an
**ASIN**, the identifier the audio catalogues go by; it often has no ISBN. It also carries, when
known, **its theoretical number of pages** — the book's on paper —, which is what it earns by: it
is never shown, and never measures a reading. Dune on paper at Robert
Laffont, in pocket, and heard at Audiolib are three editions of one book.

**A book in the person's library** links them to a book, once: the person never has the same book
twice. It carries:

- **the edition they own** — or, for a book wanted, **the one they aim at** —, on paper or audio,
  chosen as the book is added, and changeable afterwards. **Its length — pages, or minutes in audio — is what the readings are measured
  against**;
- **a rating, from 1 to 10**, and **a review**, a long text — both optional, written at any time,
  and earning nothing. Every rating counts towards the book's **readers' rating** (below);
- **its readings**: one or more, the latest first;
- **the shelves it is on** (below): none, one or several.

**A reading is one time through the book.** Reading it again is a new reading of the same book of
the library, which earns again; the earlier ones stay, as they were.

**A reading is read in one edition**: the one owned while it is open, the one it was read in once
it has ended. **Changing the edition moves nothing earned**: a reading ended keeps its edition. The
reading « En cours » follows the new edition — at the same page if both are on paper, at the same
time if both are audio; from one format to the other its position is unsaid again, minutes not
being pages. The change is refused while that reading stands beyond the end of a new edition of the
same format. A reading reopened then ended again counts the edition owned then.

## The readers' rating

**A book carries its readers' rating**: the average of every rating its readers gave it, from 1 to
10, to one decimal, and **how many they are** — « 7,5 / 10 · 2 votes ». Every reader weighs the
same, whatever they read of the book, and so does the person's own rating: it is one of them. It
follows them at once: a rating given, changed or taken back, a book taken out of a library with its
rating, works it out again. Nobody rated it, it has none — « Pas encore noté ».

It is shown **beside the person's own**, never instead: « Ma note 8 / 10 » is what they said;
the readers' rating, what everyone did. Until lisar has a community, it is often the person's own
rating alone, « 8,0 / 10 · 1 vote ».

## The shelves

**A shelf is the person's own**, named as they like — « Vacances 2027 », « Prêtés à Julie »,
« Relire un jour » —, once each: two shelves never share a name, the case aside. It holds books of
their library, wanted ones included, and **a book is on as many shelves as they like**. A shelf
sorts, and **earns nothing**: what earns is the reading, and the primary genre.

The genres are the catalogue's, the same for everyone; the shelves are the person's, for whatever
order they have in mind.

- **Deleting a shelf** takes its books off it, never out of the library; it asks first.
- **Taking a book out of the library** takes it off its shelves too.
- **Renaming a shelf** keeps its books on it.

## A reading's statuses

| Status | Label | What it means |
| --- | --- | --- |
| `wishlist` | « Envie » | the person wants the book, and has not got it yet — to buy, to be given, to borrow |
| `to_read` | « À lire » | the person means to read it |
| `reading` | « En cours » | started |
| `read` | « Lu » | read to the end |
| `abandoned` | « Abandonné » | given up on, at a page — or a time heard — the person gives |

- A reading starts **« Envie »**, **« À lire »** or **« En cours »** as the person adds the book;
  **« À lire »** or **« En cours »** as they read it again — the book is in hand by then.
- **« Envie » → « À lire »**: having it, « Je l'ai ». Nothing is started, nothing earned.
- **« Envie » → « En cours »**: starting it straight away — it is had, then.
- **« Envie » is neither finished nor given up on**: the book is had first. It is open all the same:
  the book is in the library once, is not read again, and follows the edition aimed at.
- **« À lire » → « En cours »**: starting it. Its start date is that day.
- **« À lire » or « En cours » → « Lu »**: finishing it. Its end date is that day.
- **« À lire » or « En cours » → « Abandonné »**: giving up, which **asks where it stopped** — a
  page from 1 to the edition's pages less one, or in audio a time heard before the end: stopping at
  the end is having read it. What is offered is the current position, when there is one.
- **« Lu » or « Abandonné » → « En cours »**: reopening it, at any time, as a task is reopened.
  It takes back what the reading earned; finishing it again earns by what holds then.
- **A stopping point can be corrected** at any time: it is reopening and giving up again, in one
  step.
- **Reading again** comes from the book's window, once its latest reading has ended:
  « Relire » makes a new reading, « À lire » or « En cours ».
- **A reading is reopened only while no other reading of the book is open**: the book is read one
  time at once.
- **Deleting a reading takes back what it earned**, whatever its status. **The last reading of a
  book is not deleted alone**: « Retirer de la bibliothèque » takes the book out, with its readings,
  its rating and its review, and takes back what they earned.

## Where the person is

**A reading « En cours » carries where the person is**, which they update when they like: on paper
the page, from 0 to the edition's pages; in audio the time heard, typed « 3:20 », from 0 to the
edition's duration. It draws the reading's progress bar, « 120 / 300 » or « 3 h 20 / 12 h 30 », and
is what is offered when giving up. **It earns nothing by itself**: a reading earns when it ends.

## What a reading earns

**A reading earns when it ends**, to Intelligence. On paper:

- **read**: **10 per page** of the edition it was read in — a 300-page edition earns 3 000;
- **abandoned**: **10 per page read**, up to its stopping page — stopped at page 120, it earns
  1 200.

In audio, **80 % of what the book earns on paper**:

- **heard to the end**: 80 % of **its theoretical pages** × 10 — Dune heard, at 712 pages, earns
  5 696, however long its narration. **An audio edition with no pages known** earns **4 per
  minute** instead — 300 pages are some 10 hours heard, and 600 minutes × 4 is 80 % of 3 000;
- **abandoned**: that much **in proportion to the time heard** — stopped at 3 hours of 10, 30 %.

Either way:

- **read to the end** also earns **100 to Volonté**: finishing what one started. An abandoned
  reading does not.

Nothing is earned « À lire » or « En cours ». The rest — reopening, correcting, deleting — is
above. The details are on the [Statut](status.md#a-book)'s page.

## The page

**« Bibliothèque »** in the menu, a book icon. Five tabs, **« En cours »** open on arrival:
« En cours », « À lire », « Lus », « Abandonnés », « Envies », each with its count. **A book shows once, in
the tab of its open reading — a book has one at most — or else of its latest**; its other readings
are in its window.

- **A book's line**: the owned edition's cover (a plain placeholder without one), the title, the
  authors, then by the status of the reading it is shown by:
  - « En cours »: the progress bar and « 120 / 300 » — « 3 h 20 / 12 h 30 » in audio —, and the
    actions to note where the person is, finish it, give up;
  - « À lire »: « Commencer », and the actions to finish it or give up straight away;
  - « Envie »: its length, « Je l'ai », which moves it to « À lire », and « Commencer »;
  - « Lu »: its end date and what it earned, « +3 000 XP »;
  - « Abandonné »: where it stopped, « Arrêté p. 120 / 300 » or « Arrêté à 3 h 00 / 10 h 00 », its
    end date and what it earned;
  - « Audio », for a book heard;
  - the readers' rating, « ★ 7,5 / 10 · 2 votes », once anyone gave one;
  - the person's own, « Ma note 8 / 10 », once given;
  - the shelves it is on, one chip each.
- **The shelf filter**, « Étagère », above the tabs once the person has a shelf: empty on arrival —
  « Toutes les étagères » —, a shelf narrows every tab to its books, counts included.
- **« Gérer les étagères »** in the heading opens a window listing the shelves by name, each with
  how many books it holds — « Vide » for none —: create one, rename one, delete one, which asks
  first and says its books stay in the library.
- **The book's window** shows every field of the book and of the owned edition — its genres, its
  series « Le Cycle de Dune · tome 1 », the edition's collection « Folio · n° 2 », in audio its
  duration, narrators and ASIN —, the readers' rating, the person's own, the
  review, its shelves, and the readings, the latest first. From there: change the edition, rate it,
  review it; tick or untick its shelves — at once, no saving —, or create one, which the book goes
  on straight away;
  reopen or delete a reading; « Relire »; « Retirer de la bibliothèque », which asks first.
- **« Ajouter un livre »** opens a window searching the catalogue by title, author, narrator, ISBN
  or ASIN, each book with its readers' rating once it has one; the person picks a book, the
  edition they own, and whether it goes in « À lire », « En cours » or « Envie » —
  nothing is preselected. A book already in the library says so, and is read again from its own
  window.
- Each tab lists its books by the date of the reading they are shown by: the latest started, added
  or ended first.

## Not here yet

The third-party book API — for audio, Audnexus, which mirrors Audible's catalogue by ASIN with
durations and narrators — and the back-office catalogue pages; the author, publisher and narrator
pages and the filters by them; the series and collection pages, and the filters by them and by
genre; a genre's experience modifier; reading
sessions and time spent; reading on the dashboard; other readers' reviews, notes or quotes; anything
shared with friends.
