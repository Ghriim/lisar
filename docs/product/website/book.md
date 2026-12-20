# Website · A book's page

`/bibliotheque/:id` — one book of the person's [library](library.md), and **everything done with
it**: the library's list only leads here, by « Consulter ». « Revenir » goes back to the list. It
is read off the library's one call, `GET /api/me/books`: arriving asks the server nothing new. A
book not in the person's library — another person's, or one taken out — says so: « Ce livre
n'est pas dans ta bibliothèque. »

## What the page shows

Four cards, one under the other, each with its own actions at the end of its heading: « Résumé »,
its editions, its reading, its shelves.

**« Résumé »**. On the left the current edition's **cover**, large — a plain placeholder without
one —; **everything else on its right** — under it on a phone:

- **the title, first and larger** than anything else on the page;
- **the book's own fields** — authors, readers' rating, then **the summary**, « Pas de résumé »
  when the catalogue has none, genres, series « Le Cycle de Dune · tome 1 », the date added. The
  authors are said there only;
- **at the bottom**, what it earned and can earn:
  - **« Rapporté +3 000 XP »**, once a reading has ended: what the book's ended readings earned,
    read or abandoned, added up;
  - **« À gagner +7 120 XP »**, while a reading is open — « Envie », « À lire » or « En cours »:
    what finishing it would earn, in its edition ([what a reading earns](library.md#what-a-reading-earns));
  - both at once for a book read again.

« Retirer de la bibliothèque », at the end of its heading, asks first and then goes back to the
list.

**« Éditions »** — « Édition » while there is one —, **the editions the person has of the book:
each one a reading of theirs is in**, once — each reading has its own
([editions](library.md#the-catalogue-and-the-persons-books)). Nothing else is declared: the person
has another edition by reading the book in it. **The current one first** — the open reading's, or
else the latest's —, marked « Actuelle », then by their latest reading. Each under its heading,
« Papier · Robert Laffont » or « Audio · Audiolib », with how many readings — « 2 lectures » —, its
length — pages, or duration in audio —, its collection « Folio · n° 2 », in audio its narrators and
ASIN, its ISBN. **« Modifier »**, at the end of the card's heading **while a reading is open**,
opens the window that changes that reading's edition; an ended reading keeps the one it was read
in.

**« Lecture »**, in two groups:

- **« Évaluation »**: « Ma note », « 8 / 10 » or « Pas notée », and the review, **only once the
  person wrote one**. **« Noter »**, at the end of its heading, opens the window that rates the
  book, from 1 to 10, and reviews it — both optional;
- **« Sessions de lecture »** — « Session de lecture » while there is one —, the latest first:
  status, dates, what each earned or would, where an abandoned one stopped, its length while it
  waits — « 416 pages » or « 12 h 30 d'écoute » —, and under one « En cours » its progress bar and
  « 120 / 300 pages » — « 3 h 20 / 12 h 30 » in audio —, the unit always said. **Each reading
  carries its own actions**: « Je l'ai » for one wanted, « Commencer » for one wanted or to read,
  « Noter la page » — « Noter le temps écouté » in audio — while under way, **« Terminer » and
  « Abandonner »**, which asks where it stopped, for one to read or under way; reopen an ended one
  while none is open, delete one but the last. **A new reading starts here**: « Relire », at the
  end of the group's heading, once every reading has ended, adds a reading « En cours » started
  that day, at once — nothing asked.

**Its shelves**, ticked or unticked at once, no saving, and a new one created there, which the
book goes on straight away.

The rules behind each — statuses, positions, editions, what is earned — are the
[library's](library.md).
