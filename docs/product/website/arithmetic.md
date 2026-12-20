# Website · Calcul mental

A screen of its own, « Calcul mental » in the menu: sessions of 60 seconds, as many calculations
as can be solved at the level chosen. A right answer earns experience in **Esprit**.

## The screen

- **The five levels**, one line each: what the level asks (« + et −, deux nombres jusqu'à 20 »),
  what a right answer earns (« 2 XP »), the record there — the best session, in right answers —,
  and « Commencer ». A level not unlocked yet shows a lock and what opens it (« 15 bonnes
  réponses au niveau 2 »); it cannot be started.
- **What today has earned**, against the day's ceiling: « 340 / 1 000 XP aujourd'hui ». Once the
  ceiling is reached, it says that the sessions still count for the records and the levels, and
  earn nothing more today.
- **The history**: the sessions, the latest first — the day and time, the level, the right
  answers out of those given, the experience earned.

## A session

Full screen: the calculation, large, a field to answer in, and the time left. The field takes the
keyboard at once and **Entrée** sends the answer; nothing else needs the mouse.

- **The server asks, the server corrects.** Starting a session asks the server for it: it notes
  when it started and gives the first calculation. Each answer goes to the server, which says
  whether it is right — and the right result when it is not — and gives the next calculation.
  The website never works a calculation out nor counts a score: nothing it sends can make a
  wrong answer right.
- **60 seconds, counted from the start the server noted.** An answer that reaches it later does
  not count, whatever the page's own countdown showed. When the time is up, the screen shows the
  session's result: right answers, answers given, the experience earned, a new record if it is
  one, a level unlocked if it opens one; then « Recommencer » and « Revenir ».
- **A wrong answer costs time, nothing else.** It earns nothing, takes nothing back, and the
  next calculation comes straight away.
- **A session is never abandoned**: leaving the screen, closing the tab, it ends by itself at 60
  seconds with what was answered by then.
- **A decimal answer takes the comma or the point**: « 3,5 » and « 3.5 » are the same answer.

## The levels

| Level | Operations | Numbers | Besides |
| --- | --- | --- | --- |
| 1 | + − | two, up to 20 | — |
| 2 | + − × | two, up to 100 | × within the times tables |
| 3 | + − × ÷ | three, up to 100 | ÷ always exact, no parentheses |
| 4 | + − × ÷ | three or four, up to 1 000 | with parentheses |
| 5 | + − × ÷ | three or four, up to 1 000 | with parentheses, decimals with one digit after the point |

From level 3, × and ÷ always take a whole number from 2 to 10 on one side — 7 × 64, never 87 × 64
— and ÷ is always exact. No step of a calculation goes below zero nor above 10 000. Up to level 4,
every result is a whole number; at level 5 it has one digit after the point at most.

**Level 1 is open from the start. A level opens the next one with 15 right answers in one
session.** Once open, a level stays open.

## What it earns

| Level | 1 | 2 | 3 | 4 | 5 |
| --- | --- | --- | --- | --- | --- |
| A right answer | 2 XP | 4 XP | 7 XP | 12 XP | 20 XP |

All of it to **Esprit**, earned as each right answer is given.

**Mental arithmetic earns 1 000 XP a day at most.** The answer that reaches the ceiling earns what
is left below it; past it, the sessions go on and count for the records and the levels, and earn
nothing. A day starts at midnight in `Europe/Paris`, like everywhere else in the app.

## The records

One per level: the most right answers in one session there. A session past the day's ceiling
counts all the same — the record measures arithmetic, not experience.

## Not in v1

- choosing the session's length;
- choosing the operations apart from the level;
- statistics beyond the history: speed per calculation, the operations most often missed.
