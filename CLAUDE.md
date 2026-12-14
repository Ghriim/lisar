# CLAUDE.md

## Documentation

`docs/` est la source de vérité, à alimenter au fil du développement :

- `docs/dev/` — conventions, architecture, schéma de base de données, et `api.md`, la liste de
  toutes les routes : à mettre à jour dès qu'une route est ajoutée, modifiée ou retirée.
- `docs/product/` — description des fonctionnalités, **une page md par écran**, réparties en
  `website/` et `admin/`. `docs/product/README.md` explique le découpage et porte les règles
  transverses aux deux fronts.

## Avant d'écrire du code

Lire `docs/dev/architecture/backend-architecture.md`. C'est la convention du projet :
layering `Infrastructure → UseCase → Domain`, `<Noun>DataModel` sous `Domain/DTO/DataModel/`
(le mot « entity » n'existe pas ici), accès données via Gateway, `OutputFactory` obligatoire,
un validator par use case, qui appelle ses contraintes une à une et accumule les violations,
aucune fonction sur un DTO hormis son constructeur, `final readonly` par défaut, comparaisons Yoda.

Sa §13 est la checklist pour ajouter une feature, sa §15 la liste des anti-patterns.

**Tout nouveau type de composant** (nouveau suffixe, nouveau dossier sous `Domain/DTO/` ou
ailleurs, nouveau rôle de classe) **se valide explicitement avec l'utilisateur avant d'être
écrit** : s'arrêter, expliquer pourquoi les types existants ne suffisent pas, proposer, attendre
l'accord. Le catalogue de la §5 est fermé.

**Aucun dossier ne se crée directement sous `Domain/`, `Infrastructure/` ou `UseCase/`** sans
validation explicite préalable de l'utilisateur, qu'il soit technique ou métier (§4).

**DataTransformer ou Evaluator : toujours demander à l'utilisateur**, avec l'analyse qui mène au
choix (ce qui entre, ce qui sort, le concept change-t-il, y a-t-il un calcul et plusieurs
sources). Un DataTransformer change le format sans changer le concept ; un Evaluator agrège des
sources pour calculer une autre donnée (§6.18, §6.20). L'objectif est d'apprendre à trancher seul.

Ce qui découle d'une écriture passe par un événement synchrone levé par le persister :
`docs/dev/architecture/domain-events.md`.

Pour le front, lire `docs/dev/frontend-conventions.md` : libellés de boutons, actions de
formulaire, modales, et le fait que rien n'est présélectionné par défaut.

## Commandes

Tout passe par `make`. Côté back, rien ne se lance depuis l'hôte : chaque cible entre dans le
bon conteneur.

| Cible | Fait |
| --- | --- |
| `make setup` | installe les hooks git (`.git-hooks/`) |
| `make build` | rebuild complet, conteneurs up, migrations sur la base de dev |
| `make start` | `build` + `reset-db` + `load-fixtures` |
| `make start-website` / `make start-admin` | lance le serveur de dev du front et l'ouvre |
| `make stop` | arrête les conteneurs |
| `make reset-db` / `make reset-test-db` | drop + create + migrate (dev / test) |
| `make load-fixtures` | charge les fixtures Doctrine sur la base de dev |
| `make cs-fix` / `make stan` | PHP-CS-Fixer / PHPStan niveau 8 |
| `make test` | suite complète (migrations, puis unit, puis integration) |
| `make test-unit` / `make test-integration` | une suite, avec `file=`, `class=`, `debug=true`, `coverage=true` |
| `make pre-commit` | `cs-fix` + `stan` + `test-unit`, la séquence du hook |
| `make db-connect` | shell MySQL sur la base de dev |

Les deux fronts sont des applications Node : elles tournent sur l'hôte, pas dans un conteneur.
