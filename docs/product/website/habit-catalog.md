# Website · Habit catalogue

`/habitudes`, in the menu as **Habitudes** (a sprout), and reached from « Voir toutes les
habitudes » in the « Gérer les habitudes » window ([habits](habits.md)): every
habit the platform offers, to take one on.

The habits are the **catalogue an administrator maintains** ([back-office](../admin/habits.md)): an
inactive one is not offered. The person creates none.

## Searching

On top, three filters, which combine — each **empty, meaning no filter**, until chosen:

- **« Chercher »**, a text: the habits whose **name** holds it, accents and case aside — « eau »
  finds « Boire de l'eau »;
- **« Catégorie »**: one of the categories the catalogue's habits are filed in, « Toutes les
  catégories » by default;
- **« Stat »**: one of the six, « Toutes les stats » by default — the stat a habit feeds is its
  category's, **Volonté** when it is filed in none ([what a habit earns](status.md#a-habit)).

With nothing matching, the list says « Aucune habitude ne correspond. »; with an empty catalogue,
« Aucune habitude au catalogue pour le moment. ».

## A habit

One flat list, by name. Each habit shows its **name**, then as chips its **category** (when it has
one), **the stat it feeds**, and how it is kept — **« Manuel »** or **« Automatique »**.

- **Not kept**: the **plus** (« Suivre ») takes it on and unfolds under its line the form of the
  « tous les jours » it starts with, to say there and then which days it counts — or to keep every
  day and leave.
- **Kept**: the same line as in « Gérer les habitudes » — the days it counts and its run after the
  name, **today's tick**, « Planifier », « Retirer » (the minus, red), and **its last seven days**
  under it ([habits](habits.md)). Dropping it keeps its history: taking it back
  on later picks its run back up.

Everything is read from `GET /api/me/habits/subscriptions`, which carries for each habit the stat
it feeds and, for a kept one, its schedules and its line (`kept`: its week, its run, today).
