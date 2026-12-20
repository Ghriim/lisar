# Library · benchmark against Goodreads and Babelio

Written on 2026-12-20, as input for the next interviews on the [library](website/library.md). Not
a spec: nothing here is decided. It lists what the two reference reading sites offer, what lisar
already has, what it lacks, and how much each gap matters **for lisar**: a daily life RPG where
reading feeds Intelligence, not a social network about books.

**Sources.** Babelio: its own guide and help pages, read on 2026-12-20. Goodreads: its official
help pages could not be read (404), so this relies on its blog (the « Did Not Finish » shelf,
March 2026), third-party articles (half and quarter stars, October 2026), and well-known features.
Entries marked *(unverified)* could not be checked against a source that day. Links are at the
bottom.

Legend: ✅ lisar has it · 🟡 partly · ❌ missing · ➖ out of scope by design.

## 1. Library and reading statuses

| Feature | Goodreads | Babelio | lisar |
| --- | --- | --- | --- |
| Statuses | Want to Read, Currently Reading, Read, **Did Not Finish** (since March 2026) | lu, à lire, en cours, abandonné, wishlist | ✅ À lire, En cours, Lu, Abandonné |
| Wishlist / books not owned | via a custom shelf | **pense-bête**: to read, buy, give, or just keep track of | ✅ « Envie », a fifth status, in the edition aimed at |
| Custom shelves / tags | custom shelves, several per book | **étiquettes** (tags), several per book, in bulk | ✅ shelves of one's own, several per book; not in bulk |
| Private library | per review | a « bibliothèque privée » checkbox | ➖ nothing is public yet |
| Owned, lent, to swap | owned books *(unverified)* | « à échanger » | 🟡 the edition owned; nothing for lending |
| Several readings of a book | read count, one set of dates per reading *(unverified)* | not documented | ✅ readings, « Relire », each one earns |
| Filter and sort the library | by shelf, date, rating | by rating, date, genre | 🟡 five tabs by date, a shelf filter |

## 2. Reading progress

| Feature | Goodreads | Babelio | lisar |
| --- | --- | --- | --- |
| Where the person is | page or percent, with a comment *(unverified)* | the page reached | ✅ page, or time heard in audio |
| Start and end dates | yes, editable | yes | 🟡 set on the day of the action, not editable |
| Reading days / sessions | — | « jours de lecture » | ❌ (« reading sessions » are already listed as not here yet) |
| Audiobooks | a format among editions; Year in Books counts their pages | not documented | ✅ minutes, narrators, ASIN, theoretical pages |

## 3. Rating, review, quotes

| Feature | Goodreads | Babelio | lisar |
| --- | --- | --- | --- |
| Rating | 1 to 5 stars, **half and quarter stars since October 2026** | a rating; scale not documented | ✅ 1 to 10 |
| Review | public or private, formatted | a review, or a link to one written elsewhere | ✅ a plain long text |
| Spoilers | spoiler tag | `[masquer]…[/masquer]` | ❌ (moot while nothing is shared) |
| Quotes | quotes per book and author *(unverified)* | quotes per book and author; **scan the page** to add one | ❌ |
| Notes and highlights | Kindle notes and highlights *(unverified)* | — | ❌ |
| Community rating | average and breakdown per book | average per book | ➖ no community yet |

## 4. Catalogue

| Feature | Goodreads | Babelio | lisar |
| --- | --- | --- | --- |
| Books, editions, ISBN | yes; librarians merge editions | yes; members add missing editions | ✅ books, print or audio editions, ISBN, ASIN |
| Authors | author pages, author program | biography, photos, quotes, roles (translator, illustrator…) | 🟡 a name only; no role, no page |
| Publishers and collections | — | publishers' and collections' pages | ✅ records, no page yet |
| Series | series pages | « séries et sagas » | ✅ series and volume number, no page yet |
| Genres | from the community's shelves *(unverified)* | from the community's tags | ✅ primary (earns) and secondary genres, set by the catalogue |
| Trigger warnings | — | in the database | ❌ |
| Adding a missing book | librarians | any member, by hand | ❌ third-party API planned, back-office planned |
| Barcode scan | yes, mobile app | yes, mobile app | ❌ |
| Import / export | CSV both ways | import from a file, a web page, an Amazon list, as long as it has ISBNs | ❌ |

## 5. Goals, statistics, gamification

| Feature | Goodreads | Babelio | lisar |
| --- | --- | --- | --- |
| Yearly reading goal | **Reading Challenge**: a number of books, ahead or behind pace | annual personal challenge | ❌ |
| Themed challenges | groups' challenges | collective challenges, the « rentrée littéraire » challenge | ❌ |
| Year recap | **Year in Books**: books, pages, average rating, most and least read | — | ❌ |
| Statistics | thin: challenge and counts per shelf | per month, genre, publisher, country | ❌ |
| Badges | — | first steps badges, bronze, silver and gold insignia, **expertise per genre** | ❌ |
| Points, levels | — | none | ✅ **XP to Intelligence and Volonté, levels** — lisar's own ground |
| Quiz | — | quizzes about books | ➖ belongs with « mental training » |

## 6. Social and discovery

| Feature | Goodreads | Babelio | lisar |
| --- | --- | --- | --- |
| Friends, following, feed | yes | friends, followed readers, feed, messages | ➖ « anything shared with friends » is not here yet |
| Groups, forums, book clubs | yes | yes | ➖ |
| Lists | **Listopia**, by the community | thematic lists, up to 200 books | ❌ |
| Recommendations | from history and ratings | from readings, ratings, tags; « que lire après » | ❌ |
| Release calendar, alerts | new releases of followed authors *(unverified)* | release calendar, monthly alerts | ❌ |
| Giveaways, awards | Giveaways, Choice Awards | **Masse Critique**, Prix Babelio | ➖ |

## What lisar does that neither does

- **Reading earns**, and earns by the length really read: pages, or minutes in audio at 80 %,
  abandoned books in proportion. Babelio has badges and Goodreads a yearly count; neither turns a
  page into progress elsewhere in a person's life.
- **Audio is a first-class format**: a position in minutes, its narrators, its theoretical pages.
- **Each reading is its own record**, with its own edition: reading again earns again, and the
  earlier ones stay as they were.
- **The genre that earns is chosen by the catalogue**, one per book, where both sites derive
  genres from what the community types: a stable footing for a modifier per genre.

## What is missing, by relevance to lisar

**High: feeds the gamification, or is needed to use the library every day.**

1. **Catalogue fed by an API**, with **barcode scan** and **import** (CSV from Goodreads or
   Babelio, by ISBN): without them the library is empty. The API is already the next step.
2. **A yearly reading goal**, in books or pages, ahead or behind pace: both sites have it, and it
   is a natural quest for lisar, earning on reaching it.
3. **Reading statistics and a year recap**: per month, genre, format, pages and hours. Babelio's
   are its most praised feature; Goodreads' recap is its most shared. lisar already has the data.
4. **Editable start and end dates**: needed to enter books read before lisar. What such a reading
   earns is to settle, since nothing historical is taken back elsewhere.
5. **Badges per genre**, after Babelio's experts: lisar's primary genre is ready for it.

**Medium: comfort, or later.**

6. **Quotes**, per book, with the page: a reader's habit on both sites, and material for
   flashcard revision.
7. ~~**A wishlist** for books not owned, Babelio's pense-bête.~~ Done: « Envie » (2026-12-20).
8. **Filters**: by genre, series, author, rating. Already listed as not here yet.
9. **Series, author, publisher and collection pages**: « tome 2 of 7 read », the next volume to
   read.
10. **Reading sessions**: the days read, and time spent, which could earn per session and not only
    at the end. Already listed as not here yet.
11. **A wider rating scale**: Goodreads went down to quarter stars; lisar's 1 to 10 already offers
    that much.

**Low, or out of scope until lisar has a community.**

12. ~~Personal tags or custom shelves.~~ Done: the person's own shelves (2026-12-20).
13. Lists, recommendations, release alerts.
14. Friends, feed, groups, giveaways, awards, spoiler tags. (Community ratings are done.)

## Sources

- Babelio, [Tout savoir sur Babelio : le guide ultime](https://www.babelio.com/article/2608/Tout-savoir-sur-Babelio--le-guide-ultime)
- Babelio, [Aide](https://www.babelio.com/aide.php)
- vread.fr, [Babelio avis](https://www.vread.fr/blog/babelio-avis) — a competitor's review
- Goodreads, [New! Did Not Finish Shelf is On Its Way](https://www.goodreads.com/blog/show/3092-new-did-not-finish-shelf-is-on-its-way)
- Goodreads, [Get Ready for Year in Books 2025](https://www.goodreads.com/blog/show/3064)
- Books of Brilliance, [Goodreads Finally Adds Half-Star and Quarter-Star Ratings](https://booksofbrilliance.com/2026/10/11/goodreads-half-star-quarter-star-ratings/)
- Bookwise, [How the Goodreads App Works in 2026](https://bookwiseapp.com/blog/the-goodreads-app-a-complete-guide-to-features-how-it-works) — a competitor's guide
- Bookishelf, [Goodreads Reading Challenge 2026](https://www.bookishelf.com/goodreads-reading-challenge-2026/)
