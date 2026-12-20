# Backend architecture blueprint

This document describes a backend architecture **as a reusable template**, extracted from a
production PHP/Symfony microservice. It is written so that an engineer (or an AI agent) who has
never seen the original codebase can build a **different application, with a completely different
functional purpose, but with an identical structure** — so that developers familiar with the
original feel instantly at home.

Nothing here is tied to the original business domain. All examples use a neutral placeholder
domain (`Account` / `Subscription` / `Plan`) — replace it with yours.

> **How to use this document.** Read §2 to §5 to understand the layering. Use §6 as a copy-paste
> catalogue of building blocks. Use §13 as the checklist when adding a feature. §14 lists the
> points where the source codebase is inconsistent and the ruling this blueprint adopts.

---

## 1. Stack

| Concern | Choice |
| --- | --- |
| Language | PHP 8.4 (`declare(strict_types=1)` everywhere) |
| Framework | Symfony 8.1 (framework-bundle, no full-stack `symfony/symfony`) |
| Persistence | MySQL 8 via Doctrine ORM 3 + Doctrine Migrations |
| HTTP in | Symfony controllers, JSON only, documented with `nelmio/api-doc-bundle` (OpenAPI attributes) |
| HTTP out | `symfony/http-client` |
| Mapping data model → output DTO | Hand-written, field by field, in an OutputFactory — no object mapper (§6.9) |
| Input validation | `symfony/validator` (attributes on DataInputs) + hand-written domain constraints |
| Scheduled jobs (cron) | `symfony/scheduler` on `symfony/messenger` — no system crontab |
| Event contracts | JSON Schema (`opis/json-schema`) |
| Fixtures | `doctrine/doctrine-fixtures-bundle` — plain PHP fixture classes, no YAML DSL |
| Tests | PHPUnit 13, two suites, `dama/doctrine-test-bundle` for isolation |
| Static analysis | PHPStan level 8 on `../src` (+ Symfony extension) |
| Style | PHP-CS-Fixer: `@PSR12` + `@Symfony` + `declare_strict_types` |
| Runtime | Docker Compose; every command goes through `make` |
| Observability | OpenTelemetry auto-instrumentation + Monolog |

Everything runs in containers. The host never needs PHP, Composer or MySQL.

---

## 2. The one rule: layers and their direction

```
                 ┌──────────────────────────────────────────┐
   HTTP / CLI ──▶│  Infrastructure/Controller  Infrastructure/Command
                 └───────────────────┬──────────────────────┘
                                     │  (only these two may import UseCase)
                                     ▼
                 ┌──────────────────────────────────────────┐
                 │                 UseCase/                 │
                 └───────────────────┬──────────────────────┘
                                     │  depends on Domain contracts only
                                     ▼
                 ┌──────────────────────────────────────────┐
                 │  Domain/  (DTO, DataModel, Gateway, Rules)│
                 └───────────────────▲──────────────────────┘
                                     │  implements Gateway interfaces
                 ┌───────────────────┴──────────────────────┐
                 │  Infrastructure/ (Repository, Persister, │
                 │  HttpClient, EventHandler, Serializer…)  │
                 └──────────────────────────────────────────┘
```

**Dependency matrix** (rows import columns):

| | `Domain` | `UseCase` | `Infrastructure` | Vendor |
| --- | --- | --- | --- | --- |
| `Domain` | yes | **never** | **never**, bar `#[NotTrimmed]` on a DataInput (§2.1) | only the 4 whitelisted Doctrine/`\Exception` symbols, plus `Assert` on a DataInput |
| `UseCase` | yes | yes | **exceptions only** (`Infrastructure\Exception\*`), plus tagged-service finders | yes |
| `Infrastructure` | yes — but only `Repository`/`Persister`/`EventHandler`/`HttpClient` classes touch `Domain\DTO\DataModel` and `Domain\Gateway` | only `Controller` and `Command` | yes | yes |

`src/Fixtures/` sits **outside** the three layers: dev- and test-only seed data. It may import
`Domain` and nothing else, and no application code ever references it.

### 2.1 Domain purity

`Domain/` contains **no framework**. Exactly four vendor symbols are allowed, and only in
`Domain/DTO/DataModel/`:

- `Doctrine\ORM\Mapping as ORM`
- `Doctrine\DBAL\Types\Types`
- `Doctrine\Common\Collections\Collection` and `...\ArrayCollection` (Doctrine forces to-many
  associations to be typed as `Collection<…>`; there is no array-based alternative)

Plus `\Exception`, allowed only in `Domain/Exception/`.

**`symfony/validator` constraint attributes on DataInputs are a deliberate, accepted exception.**
`#[Assert\NotBlank]`, `#[Assert\Range]` and friends live on the DataInputs in `Domain/DTO/Input/`
and that is the ruling, not a compromise waiting to be undone. The reasoning:

- a shape rule declared next to the property it guards cannot drift away from it, which is
  exactly what happens to a hand-written `Constraint` mirroring a DTO;
- the constraints double as the OpenAPI schema `nelmio/api-doc-bundle` publishes — one
  declaration, two consumers;
- they are inert metadata: nothing is executed until a validator asks, so the DTO stays a value
  object;
- the rules that actually carry business meaning (uniqueness, cross-model coherence, state
  transitions) are *not* attributes — they are `Constraint` classes (§6.8). The split is
  "shape versus meaning", and it is easy to apply in review.

**One Infrastructure symbol is allowed too, on the same grounds:**
`Infrastructure\HttpKernel\Attribute\NotTrimmed`, and only on a DataInput property. It is the
same kind of declaration as an `#[Assert\…]` — inert metadata, read by the resolver rather than
executed — and it belongs next to the property whose whitespace it protects. It lives in
`Infrastructure` because the behaviour it opts out of is the transport's (§6.12), and nothing in
the Domain is entitled to an opinion about it.

This is the **only** sanctioned Domain → Infrastructure import. A second one is a design
problem, not a precedent: the contracts a use case needs from the outside world are declared in
the Domain and implemented in Infrastructure (§6.19), never the other way round.

So the whitelist of symbols allowed in `Domain/` is the four Doctrine ones, `\Exception`,
`Symfony\Component\Validator\Constraints` in `Domain/DTO/Input/`, and `NotTrimmed` on a
DataInput property. Nothing else.

### 2.2 Why the Gateway pattern

**A gateway is the Domain's stand-in for an infrastructure dependency**: an interface declared in
`Domain/Gateway/`, in the Domain's own words, that one class of `Infrastructure/` implements. The
Domain and the use cases see the gateway only, never what is behind it.

Doctrine never leaks past `Infrastructure/`: a UseCase asks for `AccountProviderGateway`, not for
`AccountRepository` and never for `EntityManagerInterface`. The password hashing algorithm never
does either: a UseCase asks for `PasswordHasherContractGateway`, not for Symfony's hasher. This
buys two things: what is behind can be swapped, and unit tests mock one small interface instead of
Doctrine or a library.

---

## 3. Repository layout

```
.
├── .deploy/                  # Terraform/HCL per environment (infra owned, not app code)
├── .git-hooks/pre-commit     # cs-fix + stan + unit tests, aborts on unstaged reformat
├── appconfig/                # runtime config shipped with the image
├── bin/                      # console, phpunit
├── config/                   # Symfony config (see §11)
├── docker/                   # container-side assets (php ini, nginx vhost, sidecars…)
├── docs/                     # the living documentation: conventions, architecture,
│                             #   product specs, env vars, generated schema dumps
├── frontend/                 # the two React+TS+Vite apps (website, admin) — not covered here
├── fixtures/                 # NON-database assets only, shared by dev and tests
│   ├── <Integration>Mock/    #   recorded third-party payloads (.json)
│   └── <Bus>/Events/         #   sample inbound events (.json)
│                             #   DB seed data lives in src/Fixtures/
├── migrations/               # Doctrine migrations, Version<UTC timestamp>.php
├── schemas/                  # JSON Schemas of the contracts we consume/expose
│   └── import/               #   inbound event schemas, one file per event version
├── src/                      # see §4
├── tests/                    # mirrors src/, see §9
├── CLAUDE.md                 # agent-facing summary of this document
├── Makefile                  # the ONLY supported entry point for every command
├── docker-compose.yml        # app, nginx, mysql, app-test, mysql-test, sidecars
├── phpstan.neon              # level 8, paths: src
├── phpunit.xml               # two suites: unit, integration
└── .php-cs-fixer.dist.php
```

Two conventions worth copying verbatim:

- **`docs/` is the source of truth**, not the README — conventions, architecture, database
  schema and product specs alike. It is short, imperative, reviewed like code, and written as
  the work happens rather than after the fact. Split it `docs/dev/` (how the code is built)
  and `docs/product/` (what each feature does).
- **`CLAUDE.md` at the root** is a condensed, agent-readable version of the same rules plus the
  command list. Keep it in sync with `docs/`; when they disagree, `docs/` wins.

### 3.1 Commands: everything goes through `make`

Nothing is run from the host. Every target `docker compose exec`s into the right container, so
`../bin/console`, `bin/phpunit` and `vendor/bin/*` are never invoked directly.

The one exception is the front ends: they are Node applications, not PHP, and their dev
servers run on the host. They still go through `make`, so the entry point stays the same.

**Target names are kebab-case, one name per action, no aliases and no synonyms.** A target that
exists under two spellings is how `reset_db` and `reset-db` ended up meaning two different things
in the source codebase — one of them wrong. The canonical set:

| Target | Does |
| --- | --- |
| `make setup` | one-off: local files + `git config core.hooksPath .git-hooks/` |
| `make build` | full rebuild, all containers up, migrations on the dev DB |
| `make start` | `build` + `reset-db` + `load-fixtures` + the projection-building command |
| `make start-website` / `make start-admin` | start a front end's dev server and open it |
| `make stop` | stop the containers |
| `make reset-db` / `make reset-test-db` | drop + create + migrate the dev / test DB |
| `make load-fixtures` | `doctrine:fixtures:load` on the dev DB |
| `make cs-fix` | PHP-CS-Fixer on `../src` |
| `make stan` | PHPStan level 8 on `../src` |
| `make test` | full suite (migrations first, then unit, then integration) |
| `make test-unit` / `make test-integration` | one suite, with `file=`, `class=`, `debug=true`, `coverage=true` |
| `make pre-commit` | `cs-fix` + `stan` + `test-unit`, same sequence as the git hook |
| `make db-connect` | interactive MySQL shell on the dev DB |

Two rules that keep this honest:

- **The `README`, `../CLAUDE.md` and `.git-hooks/pre-commit` cite only targets that exist.** In the
  source codebase the README and the agent-facing doc both told people to run `make cs-fix` and
  `make stan` while the Makefile only defined `php-cs-fixer` and `phpstan` — two commands that
  simply failed, for months. Add a CI step that greps every `make <target>` mentioned in the docs
  and the hook against `make -qp`'s target list.
- The test containers (`app-test`, `mysql-test`) are separate from the dev ones, with their own
  database, so a test run can never touch the working data.

---

## 4. `../src` map

```
src/
├── Kernel.php
│
├── Domain/                              # pure business, no framework
│   ├── DTO/                             # the data shapes: in, out, persisted, values
│   │   ├── Input/
│   │   │   ├── DataInputInterface.php           # marker
│   │   │   ├── SensitiveDataInputInterface.php  # marker: never log this payload
│   │   │   └── <Perimeter>/[Admin/]<Verb><Thing>DataInput.php
│   │   ├── Output/
│   │   │   ├── <Perimeter>/[Admin/]<Thing>DataOutput.php
│   │   │   └── SimpleReportDataOutput.php       # generic {message} envelope
│   │   ├── DataModel/                           # Doctrine-mapped, public props, no accessors
│   │   │   ├── DataModelInterface.php           # marker
│   │   │   └── <Perimeter>/<Noun>DataModel.php
│   │   └── ValueObject/<Noun>ValueObject.php    # a value worked out, never persisted (§6.21)
│   ├── Gateway/
│   │   ├── Provider/<Perimeter>/<Noun>ProviderGateway.php   # read contracts
│   │   ├── Persister/<Perimeter>/<Noun>PersisterGateway.php # write contracts
│   │   └── Contract/<Name>ContractGateway.php               # any other dependency (§6.19)
│   ├── Factory/
│   │   ├── DataModelFactory/<Perimeter>/<Noun>DataModelFactory.php  # data model ← data model/DTO
│   │   ├── OutputFactory/<Perimeter>/<Thing>OutputFactory.php       # DataOutput ← data model
│   │   └── ValueObjectFactory/<Noun>ValueObjectFactory.php          # value object ← its rule (§6.21)
│   ├── Registry/<Perimeter>/<Name>Registry.php    # interfaces holding constants
│   ├── Validation/
│   │   ├── Validator/<Perimeter>/[Admin/]<Verb><Thing>Validator.php
│   │   └── Constraint/<Perimeter>/<Rule>Constraint.php
│   ├── DataTransformer/<Name>DataTransformer.php  # PURE formatters: the format changes, never the concept
│   ├── Evaluator/[<Perimeter>/]<Concept>Evaluator.php   # works out a new value from its sources (§6.20)
│   │                                                    #   Gamification/<Source>XpEvaluator.php: what a source earns
│   ├── Generator/<Perimeter>/<Concept>Generator.php     # draws something new at random, by its rules (§6.22)
│   ├── Exception/ValidationException.php
│   └── <Perimeter>/<DomainService>.php            # stateless domain services
│
├── UseCase/                              # application services, one per user intent
│   ├── UseCaseInterface.php              # marker
│   └── <Perimeter>/[Admin/]<Verb><Thing>UseCase.php
│
├── Infrastructure/                       # everything that talks to the outside world
│   ├── Controller/                        # one folder per perimeter, never loose at the root
│   │   └── <Perimeter>/
│   │       ├── <Aggregate>Controller.php          # what the website calls
│   │       └── Admin/Admin<Aggregate>Controller.php  # back-office surface, ROLE_ADMIN
│   ├── Command/<Verb><Thing>Command.php
│   │   └── Dev/                          # developer-only commands, never run in prod
│   ├── Repository/<Perimeter>/<Noun>Repository.php # implements a ProviderGateway
│   ├── Persister/
│   │   ├── AbstractBaseMysqlPersister.php
│   │   ├── TimestampListener.php                   # stamps createdAt / updatedAt on every write
│   │   └── <Perimeter>/<Noun>Persister.php         # implements a PersisterGateway
│   ├── HttpClient/
│   │   ├── <Integration>/                         # one namespace per outbound integration family
│   │   │   ├── <Family>HttpClientInterface.php    # tagged contract
│   │   │   ├── Abstract<Family>HttpClient.php     # shared request + logging
│   │   │   └── <Vendor>HttpClient.php             # one per third party
│   │   └── <Simple>HttpClient.php                 # one-off clients (Slack, …)
│   ├── DTO/<Integration>/<Thing>DTO.php           # third-party payload shapes
│   ├── Factory/<Integration>/<Vendor>DTOFactory.php
│   ├── EventHandler/
│   │   ├── <Bus>EventHandlerInterface.php         # tagged contract
│   │   ├── <Bus>EventHandlerFinder.php            # name → handler
│   │   └── <Topic>/<Event>EventHandler.php
│   ├── Serializer/<Thing>Denormalizer.php
│   ├── Doctrine/Type/<Name>Type.php               # custom DBAL types
│   ├── Validation/<Name>Validator.php             # schema validation, I/O bound
│   ├── DataTransformer/<Name>DataTransformer.php  # vendor parsing / sanitising, never used by Domain
│   ├── Exception/                                 # DataModelNotFound, DataInputMapping, …
│   ├── Clock/DayClock.php                         # implements DayClockContractGateway
│   └── HttpKernel/
│       ├── Attribute/MapDataInput.php
│       ├── ArgumentResolver/DataInputValueResolver.php
│       ├── DependencyInjection/<Name>Resolver.php # tagged-service locators
│       └── EventListener/
│           ├── ExceptionListener.php
│           └── XpGainListener.php                 # the experience on each write's answer
│
└── Fixtures/<Perimeter>/<Noun>Fixtures.php  # Doctrine seed data, dev/test only (§10)
```

**No folder is created directly under `Domain/`, `Infrastructure/` or `UseCase/` without the
project owner's explicit go-ahead first** — not a technical one (`DTO/`, `Gateway/`,
`DataTransformer/`…), not a business one (a perimeter, `Gamification/`, `Todo/`…). Mixing the
two kinds at the same level is what this rule exists to stop: stop, say why the existing folders
do not fit, propose, and wait. The placement this document gives a domain service —
`Domain/<Perimeter>/` (§6.17) — uses the folders that already exist; it is no licence to open a
new one. The business folders already at the
root of `Domain/` are under review.

### 4.1 Functional perimeters

Every layer is split by functional perimeter, one sub-folder (and sub-namespace) each, with the
same names everywhere:

| Perimeter | Covers |
| --- | --- |
| `Training/` | workouts and their reference data: movements, families, muscles, groups, equipment, set types |
| `Tracking/` | the trackers, one sub-folder each: `Hydration/`, `Sleep/`, `Step/`, `Weight/` |
| `Habits/` | the habit catalogue, subscriptions, entries |
| `Planning/` | planning entries, one data model per kind (training, task, habit), and the date engine they share |
| `Gamification/` | the stats and the level curve, the experience gains, the status; a movement's stats are codes of `StatRegistry` |
| `Category/` | the categories every domain sorts things into — common ones and personal ones |
| `Todo/` | tasks; priorities are a registry |
| `Arithmetic/` | mental arithmetic: the sessions of 60 seconds, their calculations and the answers given; the levels are a registry |
| `Library/` | the common book catalogue — authors, narrators, publishers, books, their print and audio editions — and each person's library: the books they own an edition of, rate and review, and their readings of them; reading statuses and edition formats are registries |
| `User/` | accounts, identities, sessions, admin comments |

- **What the back-office alone uses goes in an `Admin/` sub-folder of its perimeter**
  (`UseCase/Training/Admin/CreateSetTypeUseCase.php`), so a perimeter keeps its app and
  back-office sides side by side. Gateways, repositories, persisters, factories and constraints
  serve both sides and have no `Admin/` level.
- `Tracking/` has one more level, per tracker, everywhere but in `DataModel/` — six data models
  do not need four folders.
- **What is shared stays at the root** of its layer: markers and abstract bases
  (`DataModelInterface`, `UseCaseInterface`, `AbstractBaseValidator`,
  `AbstractBaseMysqlPersister`), generic envelopes (`PaginatedListDataOutput`,
  `SimpleReportDataOutput`), `Exception/`, `DataTransformer/`, and the technical folders of
  `Infrastructure/` (`Security/`, `Clock/`, `HttpKernel/`, `Command/`…). A domain service used
  across perimeters stays at the root of the perimeter that owns it.
- `tests/` mirrors the same layout.

---

## 5. Naming catalogue

Suffixes are **mandatory** and carry the layer contract. Domain services are the only unsuffixed
classes.

**The `DataModel` suffix marks the persisted class itself, and nothing else.** Everything built
*around* a data model is named after the bare concept: `SubscriptionDataModel` is served by
`SubscriptionProviderGateway`, `SubscriptionRepository`, `SubscriptionPersister`,
`SubscriptionDataOutput` and `CreateSubscriptionUseCase` — never
`SubscriptionDataModelRepository`. Sub-domain folders and namespaces likewise use the bare noun
(`UseCase/Subscription/`, `Domain/DTO/Input/Subscription/`).

| Kind | Pattern | Example |
| --- | --- | --- |
| Persisted data model | `<Noun>DataModel`, in `Domain/DTO/DataModel/` | `SubscriptionDataModel` |
| Read gateway (interface) | `<Noun>ProviderGateway` | `SubscriptionProviderGateway` |
| Write gateway (interface) | `<Noun>PersisterGateway` | `SubscriptionPersisterGateway` |
| Contract gateway (interface) | `<Name>ContractGateway`, in `Domain/Gateway/Contract/` — **each one validated first** (§6.19) | `PasswordHasherContractGateway` |
| Read implementation | `<Noun>Repository` | `SubscriptionRepository` |
| Write implementation | `<Noun>Persister` | `SubscriptionPersister` |
| Repository query method | `findOneFor<Context>` / `findFor<Context>` / `findOneBy<Criteria>` | `findOneForSubscriptionDetails` |
| Input DTO | `<Verb><Thing>DataInput` | `CreateSubscriptionDataInput` |
| Output DTO | `<Thing>DataOutput` | `SubscriptionDataOutput` |
| Third-party DTO | `<Thing>DTO` | `PlanDTO` |
| Use case | `<Verb><Thing>UseCase` | `CancelSubscriptionUseCase` |
| Validator | `<Verb><Thing>Validator` | `CreateSubscriptionValidator` |
| Domain constraint | `<Rule>Constraint` | `NameAvailableConstraint` |
| Data model factory | `<Noun>DataModelFactory` | `SubscriptionDataModelFactory` |
| Output factory | `<Thing>OutputFactory` | `SubscriptionOutputFactory` |
| Value object | `<Noun>ValueObject`, in `Domain/DTO/ValueObject/` | `SleepWindowValueObject` |
| Value object factory | `<Noun>ValueObjectFactory`, in `Domain/Factory/ValueObjectFactory/` | `SleepWindowValueObjectFactory` |
| Constants holder | `<Name>Registry` (an **interface**) | `SubscriptionStatusRegistry` |
| Domain service | `<Concept>` — **no suffix**, in `Domain/<Aggregate>/` | `SubscriptionEligibility` |
| Evaluator | `<Concept>Evaluator`, in `Domain/Evaluator/<Perimeter>/` — or at its root when shared | `PrescribedLoadEvaluator` |
| Experience evaluator | `<Source>XpEvaluator`, in `Domain/Evaluator/Gamification/` | `TaskXpEvaluator` |
| Generator | `<Concept>Generator`, in `Domain/Generator/<Perimeter>/` | `EquationGenerator` |
| Controller | `<Aggregate>Controller` | `SubscriptionController` |
| Console command | `<Verb><Thing>Command` | `ExpireSubscriptionsCommand` |
| Outbound client | `<Vendor>HttpClient` | `StripeHttpClient` |
| Inbound handler | `<Event>EventHandler` | `AccountCreatedEventHandler` |
| Value formatter | `<Name>DataTransformer` | `DateDataTransformer` |
| Tagged-service locator | `<Name>Resolver` / `<Name>Finder` | `PaymentHttpClientResolver` |

**This catalogue is closed.** A new kind of component — a new suffix, a new folder under
`Domain/DTO/` or elsewhere, a new role a class plays — is **validated explicitly with the project
owner before it is written**, never introduced on the way to something else. When the existing
kinds do not fit, stop, say why, and propose the new kind; once agreed, it gets its line here and
its section in §6 before any code uses it.

**Verb vocabulary for use cases** — stay inside this list so intent is greppable:
`Get…` (one, by identity), `List…` (many), `Create…`, `Register…` (create through a public,
unauthenticated sign-up — as opposed to `Create…`, which an authenticated actor performs),
`Update…`, `Delete…`, `Activate…`, `Deactivate…`, `Refresh…` (re-pull from a third party, or renew a short-lived artefact of our own, such as a
session),
`Complete…` / `Reopen…` (close and unclose something the person ticks off),
`Save…` (**one use case that both creates and updates** — the row is keyed on something other
than its id, a day for instance, so the caller cannot know which of the two it is asking for and
must not have to. Saving twice is correcting, and a single idempotent write cannot be raced into
two rows the way a `Create…`/`Update…` pair can. Use it only when that is genuinely the case:
when the caller does know, `Create…` and `Update…` stay two use cases with two sets of rules),
`Login…` / `Logout…` (open and drop a session — named after what the person does, not after
the row it writes),
`Import…` (ingest a file/feed), `Build…` (derive and persist a projection), `Process…` (consume an
event), `Fetch…` (call a third party and persist the result).

**Other naming rules:**

- Booleans are `is*` (state) or `has*` (possession): `isActive`, `hasTrial`. An idiomatic
  third-person verb (`tracksUsage`) is acceptable when it reads better, but `is`/`has` is the
  default and any deviation must justify itself.
- Console command names: `<service-prefix>:<group>:<action>`, e.g. `billing:subscription:expire`.
  Keep **one** prefix for the whole service, singular.
- Route paths are kebab-case plural nouns: `/subscriptions`, `/accounts/{id}/subscriptions`.
- Error codes are snake_case: `create_subscription_invalid`, `name_already_used`.

---

## 6. Building blocks

### 6.0 A DTO carries data, nothing else

Everything under `Domain/DTO/` — data models, DataInputs, DataOutputs, events, value objects — is a
**shape**. **The only function a DTO may declare is its constructor.** No getter, no setter, no
query helper, no computed accessor, no static named constructor, public or private: a method on
a DTO is a rule hidden in a bag of data, untested on its own and copied everywhere the bag goes.

The constructor itself only initialises: it promotes properties (DataInput, events)
or sets the collections a data model starts with. It holds no rule — it does not derive a value
from another, does not validate, does not build a child.

What used to be a method goes to the class whose job it is:

| Was | Goes to |
| --- | --- |
| a child looked up by its id in a data model's tree — a block, a set | its own **provider gateway** (§6.2), `findOneById()` — and the validator checks it is the parent's |
| a query over a data model's own tree — its sets, its blocks in order | a **domain service** (§6.17) in the aggregate's perimeter, taking the data model as argument |
| a figure worked out from a data model — a total, a count | the **domain service** or **factory** (§6.9) that needs it |
| a value derived from a DataInput — an offset from a page, a trimmed or defaulted field | the **use case**, or a domain service shared by the use cases that need it |
| a field an output carries, whatever its source | the **OutputFactory** (§6.9) |

**Code that does not follow this yet.** The rule postdates the code: data models still carry
query helpers (`WorkoutDataModel::countSets()`, `movements()`…) and some DataInputs still
expose accessors (`getOffset()`, `getName()`). They are moved as the refactoring goes; **none is
added**, and no new code is written on top of one that a refactoring can avoid.

### 6.1 DataModel

A **data model** is a persisted shape: a Doctrine-mapped class living in
`Domain/DTO/DataModel/<Perimeter>/<Noun>DataModel.php` (§4.1). It sits next to `DataInput` and `DataOutput` under
`Domain/DTO/` on purpose — these are the three data shapes the application manipulates, one per
direction: what comes in, what goes out, what is stored. Nothing else in the codebase is called an
"entity".

Data models are the only non-`final` classes (Doctrine needs to proxy them). Public properties,
**no methods but the constructor** (§6.0) — no getter, no setter, no query helper over their own
associations.

```php
<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'subscription'), ORM\Entity]
class SubscriptionDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 64, unique: true)]
    public string $reference;

    // A decimal measure is a float on a DOUBLE column, rounded by the use case before writing.
    #[ORM\Column(type: Types::FLOAT, options: ['default' => 0.0])]
    public float $discountRate = 0.0;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    public bool $isActive = false;

    #[ORM\ManyToOne(targetEntity: AccountDataModel::class, inversedBy: 'subscriptions')]
    public AccountDataModel $account;

    // No cascade here: InvoiceDataModel::$subscription carries onDelete: 'CASCADE', and the
    // database deletes the invoices with their subscription.
    /** @var Collection<int, InvoiceDataModel> */
    #[ORM\OneToMany(targetEntity: InvoiceDataModel::class, mappedBy: 'subscription')]
    public Collection $invoices;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->invoices = new ArrayCollection();
    }
}
```

Rules:

- Implement the empty marker `DataModelInterface` (it types the abstract persister's generic).
- **Every data model declares `createdAt` and `updatedAt`**, nullable `?\DateTimeImmutable = null` —
  projections, cache tables and append-only logs included, with no exception to remember. They
  are stamped by `Infrastructure\Persister\TimestampListener`, a Doctrine listener on
  `prePersist` and `preUpdate`; never assign them by hand. Why a listener and not the persister:
  it sees every row Doctrine writes — a child persisted through a cascade, a row a handler
  updates — where a persister only stamps the data model it is handed, and a tree written whole
  then needed a loop to stamp its children. `updatedAt` moves with the row's own columns: a flush
  that changes nothing on it, or only its link-table rows, leaves it.
- **A decimal is a `float` on `Types::FLOAT`** — a `DOUBLE PRECISION` column on MySQL, PHP's
  own float, so what is written is exactly what is read back. Never `Types::DECIMAL`: Doctrine
  reads it back as a string, compares that string to the float the data model holds, sees a
  change that is not one, and sends an `UPDATE` for every loaded row at every flush. Never
  `Types::SMALLFLOAT` either: a single-precision `FLOAT` keeps six or seven significant digits,
  and a training volume of 123456.78 kg comes back as 123457. Never decimal-as-string.
- **The use case rounds, the column does not.** A `DOUBLE` has no scale: it keeps whatever it is
  handed. The number of decimals kept is a `DECIMALS` constant on the data input, applied with
  `round()` before the value is assigned, and tested where it fires
  (`assertSame(62.46, …)` for a typed 62.456). A computed value — a sum, a record — is rounded
  where it is computed.
- **A child is deleted with its parent by the database, never by Doctrine.** The child's
  `JoinColumn` carries `onDelete: 'CASCADE'`; the parent's collection carries no
  `cascade: ['remove']`, and no `orphanRemoval`. Why:
  - **cost** — Doctrine's cascade loads every child it has not loaded yet, level by level, then
    sends one `DELETE` per row: a workout of 3 blocks, 4 exercises and 9 sets is 16 `DELETE`s and
    the reads before them. The foreign key does the same in the parent's single `DELETE`;
  - **one truth** — the rule lives in the schema, where every write sees it: a migration, a
    `DELETE` by hand, a future bulk delete. A cascade declared in the mapping only exists for the
    writes that go through the unit of work, and the two drift apart;
  - **nothing to forget** — a child type added later is covered by its own foreign key, with no
    collection to remember on the parent.

  What the unit of work had already loaded of those children is detached by `persistDelete`,
  without a query (§6.4). A child that is not removed with its parent — a reference such as a
  movement or a set type — takes `onDelete: 'RESTRICT'`, never `cascade` either.
- **A tree created whole is persisted from its root**: its collections carry
  `cascade: ['persist']` — and that alone — so the persister persists the root and flushes once,
  instead of walking the tree. It costs nothing: persisting only registers a row with the unit of
  work, and the flush sends the same one `INSERT` per row, in one transaction, cascade or not.
  Only an aggregate a use case writes whole takes it (a workout, its blocks, movements and sets),
  never a reference it merely points at.
- **A collection kept in an order is ordered by the database**: `#[ORM\OrderBy]` on it
  (`['position' => 'ASC', 'id' => 'ASC']`), and whoever reads it walks it as it comes — no sort in
  PHP. Doctrine never sorts a collection already loaded, so a use case that changes the order in
  the request it answers puts the collection back in that order itself
  (`ReorderWorkoutBlocksUseCase`, `ReorderRoutineBlocksUseCase`). Adding at the end or removing
  keeps the order, and needs nothing.
- A moment written to a `DATETIME` column is stored in **UTC**, always — see
  `DayClockContractGateway::asStoredInstant()`. The column has no timezone, so it keeps the wall
  clock it is handed and drops the offset: give it a moment carried in `Europe/Paris` and the
  same moment reads back two hours early. Anything that builds a moment out of a calendar day or
  a local time (a fixture, an import) passes it through the clock first.
- No data model lifecycle callbacks; side effects live in the persister. The timestamps are the
  one thing a Doctrine listener does, in `Infrastructure/` — never on the data model.
- Inline `//` comments on non-obvious columns (units, business meaning, why nullable) are
  encouraged and reviewed.

### 6.2 Gateways

A gateway is the Domain's stand-in for an infrastructure dependency (§2.2): the use case states
what it needs, an `Infrastructure/` class does it. Gateways are the **only** contracts a use case
sees. There are three kinds, each its own folder under `Domain/Gateway/` and its own suffix:

| Kind | Stands in for | Implemented by |
| --- | --- | --- |
| `<Noun>ProviderGateway` | reading a data model | `Infrastructure/Repository/` (§6.3) |
| `<Noun>PersisterGateway` | writing a data model | `Infrastructure/Persister/` (§6.4) |
| `<Name>ContractGateway` | any other dependency: hashing, signing, randomness… | the `Infrastructure/` folder of its concern (§6.19) |

**A new kind of gateway is validated explicitly with the project owner before it is written**,
like any new kind of component (§5). Reaching for a `ContractGateway` is too, each time (§6.19).

Providers and persisters: one interface per data model per direction.

```php
// src/Domain/Gateway/Provider/SubscriptionProviderGateway.php
interface SubscriptionProviderGateway
{
    public function findOneById(int $id): ?SubscriptionDataModel;

    /** @return list<SubscriptionDataModel> */
    public function findAllForAccount(AccountDataModel $account, ?bool $isActive = null): array;
}

// src/Domain/Gateway/Persister/SubscriptionPersisterGateway.php
interface SubscriptionPersisterGateway
{
    public function create(SubscriptionDataModel $subscription): SubscriptionDataModel;

    public function update(SubscriptionDataModel $subscription): SubscriptionDataModel;

    public function delete(SubscriptionDataModel $subscription): void;
}
```

**A data model with an id is fetched by its id alone**: `findOneById(int $id)`, never
`findOneByIdForOwner($id, $owner)`. Whether the caller may touch what came back is a rule, and
rules live in the validator (§6.8): `IsOwnerConstraint` compares the data model's owner with
`$currentUser`. The owner stays in a query only where it is part of what identifies the row —
a day's entry (`findOneForOwnerAndDay`), a subscription (`findOneForOwnerAndHabit`) — or where
it scopes a list (`findAllForOwner…`).

**So is a child.** A block, a movement, a set named in a route (`/workouts/{id}/sets/{setId}`)
comes from its own provider gateway — `WorkoutSetProviderGateway::findOneById($setId)` — never
from a walk through the parent's collections on the data model (§6.0). The parent of the route
is loaded by its id too, and whether the child is one of its own is the validator's to say (§6.8).
Both are managed by the same identity map: the child fetched is the very instance the parent
already holds, so what the use case changes on it shows in the parent's output.

**No query in a loop.** A gateway call inside a `foreach` — or inside a private method the loop
calls — is one query per item: the count grows with the data, unseen until it hurts. Two
shapes come up, and each has its answer:

| In the loop | Instead |
| --- | --- |
| a `findOneById()` per id of a list the input carries | one `findAllByIds($ids)` (`findAllOfferedByIds`), then a table by id to walk the input in its own order: the database hands rows back in none, once per id |
| the same query per item of a list — the entry of each subscription, the records of each movement touched, the last time of each movement | one query taking the whole list (`IN (:subscriptions)`, `IN (:movements)`), then a table by item id in memory: the count stays the same whatever the size of the list, and an item with nothing is simply absent from the table. A « latest per item » is a `NOT EXISTS` on a later row, not a `LIMIT 1` per item. Never a collection added to fetch-join it filtered: Doctrine would keep that partial collection as the whole one for the rest of the request |

A list that is empty gets no query: the gateway answers `[]` before building one.

The **one-to-one binding is auto-wired**: because exactly one class implements the interface,
Symfony resolves it without a `services.yaml` alias. Two implementations of the same gateway is a
design error — split the gateway instead.

### 6.3 Repository (read side)

```php
<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\DTO\DataModel\AccountDataModel;
use App\Domain\DTO\DataModel\SubscriptionDataModel;
use App\Domain\Gateway\Provider\SubscriptionProviderGateway;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SubscriptionDataModel>
 */
final class SubscriptionRepository extends ServiceEntityRepository implements SubscriptionProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SubscriptionDataModel::class);
    }

    public function findOneById(int $id): ?SubscriptionDataModel
    {
        return $this->createQueryBuilder('subscription')
            ->innerJoin('subscription.account', 'account')
            ->addSelect('account')
            ->andWhere('subscription.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<SubscriptionDataModel> */
    public function findAllForAccount(AccountDataModel $account, ?bool $isActive = null): array
    {
        $qb = $this->createQueryBuilder('subscription')
            ->andWhere('subscription.account = :account')
            ->setParameter('account', $account)
            ->orderBy('subscription.reference', 'ASC');

        if (null !== $isActive) {
            $qb->andWhere('subscription.isActive = :isActive')
                ->setParameter('isActive', $isActive);
        }

        return $qb->getQuery()->getResult();
    }
}
```

Rules:

- **Never** call Doctrine's generic `find`, `findBy`, `findOneBy`, `findAll` from outside. Write a
  context-named method whose name says what the call site needs.
- **Never rely on lazy loading.** Every association a caller will read is `innerJoin`/`leftJoin`
  + `addSelect`ed in the query that loads it. This is the single biggest performance rule.
- Query builder aliases are the data model name in camelCase (`subscription`, `account`).
- A repository implements exactly one gateway, and is `final`.

### 6.4 Persister (write side)

```php
<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister;

use App\Domain\DTO\DataModel\DataModelInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Owns the flush. The timestamps are not its business: TimestampListener stamps every row
 * Doctrine writes (§6.1).
 *
 * @template T of DataModelInterface
 */
abstract class AbstractBaseMysqlPersister
{
    public function __construct(
        protected EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param T $dataModel
     *
     * @return T
     */
    protected function persistCreate(DataModelInterface $dataModel, bool $flush = true): DataModelInterface
    {
        $this->entityManager->persist($dataModel);

        if (true === $flush) {
            $this->entityManager->flush();
        }

        return $dataModel;
    }

    /** @param T $dataModel @return T */
    protected function persistUpdate(DataModelInterface $dataModel, bool $flush = true): DataModelInterface { /* … */ }

    /**
     * Deletes the row alone; the database deletes its children (ON DELETE CASCADE, §6.1). The
     * children the unit of work had loaded are detached, without a query, following the CASCADE
     * foreign keys of the mapping: left in the identity map, they would point at a parent that is
     * gone, and the next flush — a handler's — would take it for a new row.
     *
     * @param T $dataModel
     */
    protected function persistDelete(DataModelInterface $dataModel, bool $flush = true): void { /* … */ }
}
```

```php
/**
 * @extends AbstractBaseMysqlPersister<SubscriptionDataModel>
 */
final class SubscriptionPersister extends AbstractBaseMysqlPersister implements SubscriptionPersisterGateway
{
    public function create(SubscriptionDataModel $subscription): SubscriptionDataModel
    {
        return $this->persistCreate($subscription);
    }

    public function update(SubscriptionDataModel $subscription): SubscriptionDataModel
    {
        return $this->persistUpdate($subscription);
    }

    /** @param SubscriptionDataModel[] $subscriptions */
    public function updateMany(array $subscriptions): void
    {
        foreach ($subscriptions as $subscription) {
            $this->persistUpdate($subscription, flush: false);
        }

        $this->entityManager->flush();
    }

    public function delete(SubscriptionDataModel $subscription): void
    {
        $this->persistDelete($subscription);
    }
}
```

Rules:

- Time comes from `Psr\Clock\ClockInterface`, never `new \DateTimeImmutable()` — in
  `TimestampListener` as anywhere else. That is what makes timestamps assertable in tests.
- Batch methods take `flush: false` per item and flush once at the end.
- **All post-create/update/delete side effects start in the persister** (cache invalidation,
  denormalised counters, outbound notifications). A use case that persists gets them for free.
  In this project the persister **raises an event** after its flush and handlers do the work, in
  the same transaction — see [domain-events.md](domain-events.md).
- Persisters do not read. If a write needs a lookup, the use case does the lookup through a
  provider gateway and hands the data model over.
- **Every persister implements a `PersisterGateway`, without exception** — including those only
  Infrastructure writes to (API-call logs, vendor raw payloads, rebuilt projections). One rule,
  no judgement call in review, and the day a use case needs that write it already has a contract.
- A persister is injected through its gateway interface, never as a concrete class.

### 6.5 DataInput

Immutable, `final readonly`, constructor-promoted public properties, Symfony validator attributes
inline. Implements `DataInputInterface`, or `SensitiveDataInputInterface` when the raw payload
must never reach the logs (credentials, tokens, personal data).

```php
final readonly class CreateSubscriptionDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotBlank]
        public string $accountReference,

        #[Assert\NotBlank]
        public string $planCode,

        // A percentage, kept to two decimals by the use case.
        #[Assert\Range(min: 0, max: 100)]
        public ?float $discountRate = null,

        public ?string $comments = null,
    ) {
    }
}
```

Rules:

- One DataInput per use case that takes structured input. Do not share a DataInput between a
  create and an update — their rules diverge immediately.
- Attribute constraints cover **shape** (required, type, range, format). Rules that need the
  database or other data models are `Constraint` classes (§6.8).
- **Every `#[Assert\…]` carries a snake_case error code as its `message`** (`username_too_short`,
  not the component's English sentence). The violation payload is a contract two front ends read:
  shape violations and domain constraints must speak the same vocabulary, and a client must never
  have to parse prose to know which rule it broke.
- Document with a comment any bound that comes from the schema rather than the business.
- **Strings arrive trimmed.** The resolver does it (§6.12), so a DataInput never declares a
  `normalizer: 'trim'` and never exposes a `getTrimmedX()` accessor: `#[Assert\NotBlank]` sees
  the trimmed value, and the use case stores the property as it stands.
- The corollary: **a DataInput built by hand is not trimmed.** A console command, a test or an
  event handler constructing one passes values already in the shape it wants. The trim belongs
  to the transport, and nothing outside the transport gets it for free.
- Mark a field `#[NotTrimmed]` (`Infrastructure\HttpKernel\Attribute`, allowed here by §2.1)
  when its surrounding whitespace is part of the value. There is essentially one case:
  credentials. `CreateSessionDataInput` marks **every** field, because credentials are matched,
  not interpreted — editing what someone sent before comparing it would mean granting a session
  to something they did not type.

### 6.6 DataOutput

Plain `final` classes with public, non-promoted properties, filled in field by field **by their
OutputFactory** (§6.9). They are serialised directly by `JsonResponse`, so **the class is the API
contract**.

```php
final class SubscriptionDataOutput
{
    public int $id;

    public string $reference;

    public float $discountRate;

    public bool $isActive;

    public int $accountId;

    public string $accountName;

    public ?string $trialEndsAt = null;

    public ?string $createdAt = null;

    public ?string $updatedAt = null;
}
```

Rules:

- Not `readonly` — the OutputFactory creates the instance, then assigns each field.
- No attribute, no logic: the class only declares the shape. Where a field comes from — a column,
  an association flattened into `accountId` / `accountName`, a value worked out by a domain
  service — is written in the OutputFactory, and only there.
- Dates are **strings** in outputs, formatted by the single shared `DateDataTransformer`, so the
  whole API uses one date format: **ISO 8601 with offset**, `Y-m-d\TH:i:sP`
  (`"2026-09-17T14:32:05+02:00"`). No endpoint invents its own.
- The transformer an OutputFactory calls always comes from `Domain/DataTransformer/` (§6.18) —
  a Domain class never imports `Infrastructure`.
- `SimpleReportDataOutput` is the generic `{"message": "..."}` envelope for endpoints that only
  acknowledge.
- `PaginatedListDataOutput<TItem>` is the generic envelope **every** paginated list answers with:
  `items`, `total` (matching rows, ignoring pagination), `page`, `perPage`. No endpoint invents
  its own pagination shape, so a table on either front end is written once. The list's DataInput
  carries `page` and `perPage` with a hard cap; the offset is worked out by the use case, not by
  the DataInput (§6.0).

### 6.7 Registry

Constants attached to a DTO or a sub-domain live in an **interface** under
`Domain/Registry/<Perimeter>/`. An interface (not a final class with constants, **not a backed
enum**) so it can never be instantiated and constants can be referenced without importing
behaviour.

```php
interface SubscriptionStatusRegistry
{
    public const string PENDING = 'pending';
    public const string ACTIVE = 'active';
    public const string CANCELLED = 'cancelled';
}
```

Always type the constant (`public const string`, `public const int`).

**Why not a backed enum**, given PHP 8.4 has them. The values a service like this holds are
overwhelmingly *someone else's* strings — versioned event names, vendor status codes, column
values that predate the current schema. A backed enum makes an unexpected value a fatal
`ValueError` at the deserialisation boundary, which turns a third party shipping a new status
into an outage; a Registry constant makes it a value that flows through and is handled where the
business decides. It also keeps Doctrine mappings, JSON payloads and third-party contracts free of
conversion layers. Registries stay `string`/`int` typed constants, everywhere, including for
values we do own — one rule beats a per-case judgement about who owns the vocabulary.

### 6.8 Validators and Constraints

A **Validator** is the validation entry point for exactly one use case, and **every use case has
one** — named after it (`CompleteWorkoutSetUseCase` → `CompleteWorkoutSetValidator`), injected
in its constructor, called in its *validate* step. A use case without a DataInput has one too:
its rules are about the data models it loaded (a workout still in progress, a set that exists).
A use case with nothing to check still gets its validator, empty but in place, so the next rule
has a home and a reviewer never asks where validation went. The validator is `final readonly`,
has no shared interface (its `validate()` signature is typed to what it checks), returns `void`,
and throws a single `ValidationException` carrying **every** violation. **Its first parameter is
the caller**, `UserDataModel $currentUser`, handed on by the use case (§6.10) — whether a
rule reads it yet or not, so a rule about who is asking never needs a signature to change.

```php
/**
 * @extends AbstractBaseValidator<CreateSubscriptionDataInput>
 */
final readonly class CreateSubscriptionValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'create_subscription_invalid';

    /**
     * @param SubscriptionDataModel[] $existingSubscriptions
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, CreateSubscriptionDataInput $input, array $existingSubscriptions): void
    {
        $violations = $this->getViolations($input);
        $violations = ReferenceAvailableConstraint::validate($input->reference, $existingSubscriptions, $violations);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
```

`AbstractBaseValidator` wraps `symfony/validator` and turns its violation list into
`array<string, list<string>>` (property path → error codes):

```php
/**
 * @template T of DataInputInterface
 */
abstract readonly class AbstractBaseValidator
{
    public function __construct(private ValidatorInterface $validator)
    {
    }

    /**
     * @param T $input
     *
     * @return array<string, list<string>>
     */
    protected function getViolations(DataInputInterface $input): array
    {
        $violations = [];
        foreach ($this->validator->validate($input) as $violation) {
            $violations[$violation->getPropertyPath()][] = (string) $violation->getMessage();
        }

        return $violations;
    }
}
```

A **Constraint** is one reusable rule. It is `final readonly` with a **static** `validate()` that
takes the value, whatever context it needs, and the accumulated `$violations` array, and returns
the array back. Static and pure: no dependencies, no I/O, no throwing.

**A rule is written once, in its Constraint, even when the answer also has to show it.** An
OutputFactory that tells the front whether an edit would be refused asks the Constraint and reads
an empty array as « no » — `WorkoutOutputFactory` sets `isFrozen` from
`WorkoutNotFrozenConstraint` — rather than holding a second copy of the rule. A use case still
never calls a Constraint (§15): it goes through its validator.

```php
final readonly class ReferenceAvailableConstraint
{
    public const string REFERENCE_ALREADY_USED = 'reference_already_used';

    /**
     * @param SubscriptionDataModel[]              $existingSubscriptions
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(string $reference, array $existingSubscriptions, array $violations = []): array
    {
        foreach ($existingSubscriptions as $existing) {
            if ($reference === $existing->reference) {
                $violations['reference'][] = self::REFERENCE_ALREADY_USED;
            }
        }

        return $violations;
    }
}
```

Rules:

- **Accumulate, never fail fast.** A caller must be able to fix every field in one round trip.
  There is a dedicated unit test for this (§9.1).
- Error codes are `public const string` on the class that emits them — `ERROR_CODE` for a
  validator with one outcome, named constants (`ILLEGAL_STATUS_CODE`, `NOT_ACTIVABLE_CODE`) when
  several.
- Constraints receive the data models they compare against; **they never query**. The use case loads
  what the constraint needs. That is what keeps constraints static and instantly unit-testable.
- Validators throw; constraints return.
- **Every rule is a Constraint class.** A validator's `validate()` starts from the DataInput's
  shape violations (`getViolations()`, when there is a DataInput) or from `[]`, then **calls its
  constraints one by one**, each with the context it needs, threading the `$violations` array
  through, and throws if anything came back. It writes no rule inline — no `if` adding a code
  itself: a rule written there cannot be reused nor unit-tested on its own.
- **A use case never calls a Constraint itself.** It loads, hands the validator what the
  constraints need, and the validator decides. A `XConstraint::validate()` followed by a
  `throw new ValidationException` in a use case is a validator missing.
- A data model that is absent is not a violation: the use case throws
  `DataModelNotFoundException` (§6.10) before it validates anything.
- **Access comes first, and alone.** Two shared constraints in `Domain/Validation/Constraint/Common/`
  open a validator, before any other rule:
  - `IsAdminConstraint::validate($currentUser)` — the caller has the administrator role. The
    first rule of **every back-office validator**: the firewall already guards `/api/admin`, the
    domain does not lean on it.
  - `IsOwnerConstraint::validate($currentUser, $owner)` — the caller owns what they act on (the
    data model, or the parent that carries its owner: a drink's day) **and** is an active
    account. Every validator of a use case acting on a data model fetched by its id (§6.2).

  Either one failing is thrown **by itself** — the one place a validator does not accumulate:
  telling someone that a workout that is not theirs is also finished would be telling them about
  it. Both report `['currentUser' => ['not_allowed']]`, and the exception listener answers that
  code with a **401**, not the 422 of a mistake in the payload.
- **A child named in the route comes right after, alone too.** `/workouts/{id}/sets/{setId}`
  names a set *of that workout*: its `…InWorkoutConstraint` (`WorkoutSetInWorkoutConstraint`…)
  reports `['setId' => ['workout_set_not_found']]` when it is one of another workout — someone
  else's or another of the caller's — and that is thrown by itself, for the same reason: the
  rules after it would read the measures of a movement that is not in this workout. A child id
  that matches no row is still a `DataModelNotFoundException`.
- A data model named in the payload (a parent task, a category) that is someone else's is
  answered like one that does not exist: its `…UsableConstraint` reports `…_not_found`.
- **The validator runs before any early return.** A use case that answers « already done »
  without acting (`CompleteTaskUseCase`, `FinishWorkoutUseCase`) validates first, or it hands
  back someone else's data unchecked; the constraint that would refuse the action lets the
  already-done case through.

**Where validators live.** `Domain/Validation/Validator/<Perimeter>/`, mirroring the use case
— except that Habits, Training and Tracking/Hydration keep their back-office validators flat in
the perimeter folder, while Todo and User have an `Admin/` sub-folder. The layout is what the
code has; aligning it is a refactoring of its own.

### 6.9 Factories

Three families, all `final readonly`. The first two share the same two-method shape:

- `Domain/Factory/DataModelFactory/<Noun>DataModelFactory` — builds a data model (or a projection
  data model) from other data models/DTOs. `buildOne(): ?XDataModel` returns `null` when the source
  is not eligible;
  `buildMany(array): array` filters the nulls out.
- `Domain/Factory/OutputFactory/<Thing>OutputFactory` — builds a DataOutput from a data model,
  assigning every field by hand (see *No object mapper* below).
  **Every DataOutput has one, always, even when it would be trivial.** A DataOutput nested in
  several others (a movement inside a workout and inside a routine) has its own factory, which the
  others inject, rather than being assembled twice.
- `Domain/Factory/ValueObjectFactory/<Noun>ValueObjectFactory` — builds a value object, and holds
  the rule that works it out (§6.21).

```php
final readonly class SubscriptionOutputFactory
{
    /**
     * @param SubscriptionDataModel[] $subscriptions
     *
     * @return SubscriptionDataOutput[]
     */
    public function buildMany(array $subscriptions): array
    {
        $outputs = [];
        foreach ($subscriptions as $subscription) {
            $outputs[] = $this->buildOne($subscription);
        }

        return $outputs;
    }

    public function buildOne(SubscriptionDataModel $subscription): SubscriptionDataOutput
    {
        $output = new SubscriptionDataOutput();
        $output->id = (int) $subscription->id;
        $output->reference = $subscription->reference;
        $output->discountRate = $subscription->discountRate;
        $output->isActive = $subscription->isActive;
        $output->accountId = (int) $subscription->account->id;
        $output->accountName = $subscription->account->name;
        $output->trialEndsAt = DateDataTransformer::dateToString($subscription->trial?->endsAt);
        $output->createdAt = DateDataTransformer::dateToString($subscription->createdAt);
        $output->updatedAt = DateDataTransformer::dateToString($subscription->updatedAt);

        return $output;
    }
}
```

**The OutputFactory is mandatory, not conditional.** A use case never writes `new XDataOutput()`
itself: it asks the factory for `buildOne()` / `buildMany()` and that is the only way a DataOutput
comes into existence. The cost
is a handful of near-empty classes; the benefits are worth it:

- one single place to look when an endpoint's payload is wrong;
- the day a field needs logic, the signature at the call site does not change;
- the `buildMany()` loop is written once per output instead of inlined in every `List…UseCase`;
- output construction becomes unit-testable without a container.

A factory that is still a bare list of assignments after a year is not a smell — it is the seam
that let you add `trialEndsAt` without touching five use cases.

**No object mapper.** The project first filled its DataOutputs with `symfony/object-mapper`
(`#[Map(source: …)]`, `#[Map(transform: …)]`, `#[Map(if: false)]` on the output's properties),
and dropped it in December 2026. The mapper discovers what to copy at runtime, through
reflection: it reads the target class and its attributes, then walks every property through the
property accessor — on every object, so on every row of every list, nested outputs included. That
cost is paid on the hottest path of the API, every read, for no behaviour of its own: all it did
was assignments a factory can write in a few lines. Hand-written mapping is plain property
access, which PHP runs at no measurable cost, and it brings more than speed:

- **one place to read**: a field's source sat either in an attribute on the DataOutput or in the
  factory, depending on whether the mapper could express it; it is now always in the factory;
- **PHPStan sees it**: a renamed or retyped property on a data model breaks the analysis instead
  of a request, where a `#[Map(source: 'a.b')]` string was only checked at runtime;
- **no trap on nullable associations**: a dotted source could not walk through a null and raised
  a 500, which is why some fields were mapped and others assigned — `$x?->id` just works;
- **a DataOutput is a bare shape again** (§6.0), with no import beyond the other outputs it nests.

The rule that follows: **no reflection-based mapping to build a DataOutput** — no object mapper,
no serializer normalising a data model, no generic "copy the properties with the same name"
helper. An output's mapping is written out, assignment by assignment, in its OutputFactory. A
dozen lines of `$output->x = $model->x;` is the expected shape, not boilerplate to abstract away.

**The ban is on outputs only, and deliberately.** Outputs are the one place where the number of
objects to convert is not bounded: a list answers with as many outputs as it has rows, each
carrying its nested outputs (a workout's blocks, their exercises, their sets), so a per-object
reflection cost is multiplied by the size of the data. A DataInput is the opposite case — one
object per request, its size fixed by the caller's form — so its reflection cost stays flat, and
the `#[MapDataInput]` resolver keeps denormalising it with `symfony/serializer` (§6.12). Moving
DataInputs to hand-written factories was tried and dropped: the gain did not pay for a factory per
DataInput.

### 6.10 UseCase

The application service. One per user intent.

```php
<?php

declare(strict_types=1);

namespace App\UseCase\Subscription;

use App\Domain\DTO\Input\Subscription\CreateSubscriptionDataInput;
use App\Domain\DTO\Output\Subscription\SubscriptionDataOutput;
use App\Domain\DTO\DataModel\AccountDataModel;
use App\Domain\DTO\DataModel\SubscriptionDataModel;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\OutputFactory\SubscriptionOutputFactory;
use App\Domain\Gateway\Persister\SubscriptionPersisterGateway;
use App\Domain\Gateway\Provider\AccountProviderGateway;
use App\Domain\Validation\Validator\Subscription\CreateSubscriptionValidator;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\UseCase\UseCaseInterface;

final readonly class CreateSubscriptionUseCase implements UseCaseInterface
{
    public function __construct(
        private CreateSubscriptionValidator $validator,
        private AccountProviderGateway $accountProviderGateway,
        private SubscriptionPersisterGateway $subscriptionPersisterGateway,
        private SubscriptionOutputFactory $outputFactory,
    ) {
    }

    /**
     * @throws ValidationException
     * @throws DataModelNotFoundException
     */
    public function execute(UserDataModel $currentUser, CreateSubscriptionDataInput $input): SubscriptionDataOutput
    {
        $account = $this->accountProviderGateway->findOneByReference($input->accountReference);
        if (null === $account) {
            throw new DataModelNotFoundException(AccountDataModel::class);
        }

        $this->validator->validate($currentUser, $input, $account->subscriptions->toArray());

        $subscription = new SubscriptionDataModel();
        $subscription->account = $account;
        $subscription->reference = $input->reference;
        $subscription->discountRate = $input->discountRate ?? $account->defaultDiscountRate;
        $subscription->comments = $input->comments;

        $this->subscriptionPersisterGateway->create($subscription);

        return $this->outputFactory->buildOne($subscription);
    }
}
```

Rules:

- `final readonly`, implements the empty marker `UseCaseInterface`, **exactly one public method
  named `execute`**. Private helpers are allowed; a second public method means you need a second
  use case.
- Signature is **typed-direct**, and **a use case a controller calls takes the caller first**:
  `execute(UserDataModel $currentUser, XDataInput $input)`, or
  `execute(UserDataModel $currentUser, int $id, XDataInput $input)` when the identity
  comes from the route, or `execute(UserDataModel $currentUser, int $id)` for lookups and
  state transitions that take no body. No arrays, no `mixed`, no `Request`.
- **The caller is `UserDataModel $currentUser`, never an id of its own.** No `int $ownerId`,
  `$actingUserId` or `$authorId` beside it, and no query to load it: it is the account the
  firewall already loaded (§6.11), managed, so a use case makes it the owner of what it writes as
  it stands. It is handed, untouched, to the validator.
- The exceptions are the use cases no signed-in account calls: the public routes that open a
  session (login, register, refresh, logout) and a console command (`CreateAdminUseCase`). They
  take no current user.
- Return type is whatever the use case naturally produces: a DataOutput, `DataOutput[]` (annotate
  with `@return XDataOutput[]`), a scalar, or `void`.
- Canonical body order: **load → validate → mutate → persist → build the output**. Validate as
  early as the data it needs allows. The *validate* step is always there: it is one call to the
  use case's own validator (§6.8), injected in the constructor like its gateways.
- **After persisting a child, its parent's collection holds it.** Doctrine writes the foreign
  key from the owning side, but the parent already in the identity map keeps the collection it
  was hydrated with — so anything reading the parent later in the same request sees stale
  state, a derived status included. The persister keeps both sides in step, before it
  dispatches ([domain-events.md](domain-events.md)), so the use case does not add the child
  again.
- A use case **never injects `ObjectMapperInterface`**. Outputs come from an OutputFactory (§6.9).
- Missing data model → `DataModelNotFoundException`, constructed with the **data model class name**
  (`new DataModelNotFoundException(AccountDataModel::class)`).
- Every thrown exception is declared in `@throws`.
- A use case may orchestrate other use cases only through the container when the intent genuinely
  nests (an `Import…` driving a `Create…`); prefer extracting a shared domain service first.

### 6.11 Controller

Thin. Build the DataInput (via the argument resolver), call the use case, wrap in `JsonResponse`.
No business logic, no data model access, no try/catch — the exception listener owns error responses.

```php
#[OA\Tag(name: 'Subscriptions')]
final class SubscriptionController extends AbstractBaseController
{
    #[Route('/subscriptions', methods: Request::METHOD_GET)]
    #[OA\Parameter(name: 'accountReference', in: 'query', required: true, schema: new OA\Schema(type: 'string'))]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'List the subscriptions of an account.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: SubscriptionDataOutput::class))),
    )]
    public function listSubscriptions(#[MapDataInput] ListSubscriptionsDataInput $input, ListSubscriptionsUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $input));
    }

    #[Route('/subscriptions/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_PUT)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new Model(type: UpdateSubscriptionDataInput::class))]
    #[OA\Response(response: Response::HTTP_OK, content: new OA\JsonContent(ref: new Model(type: SubscriptionDataOutput::class)))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Subscription not found.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function updateSubscription(int $id, #[MapDataInput] UpdateSubscriptionDataInput $input, UpdateSubscriptionUseCase $useCase): JsonResponse
    {
        return new JsonResponse($useCase->execute($this->getCurrentUser(), $id, $input));
    }

    #[Route('/subscriptions/{id}', requirements: ['id' => '\d+'], methods: Request::METHOD_DELETE)]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Subscription deleted.')]
    public function deleteSubscription(int $id, DeleteSubscriptionUseCase $useCase): JsonResponse
    {
        $useCase->execute($this->getCurrentUser(), $id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
```

Rules:

- **The caller comes from `getCurrentUser()`**, which every controller inherits from
  `AbstractBaseController`: it returns the `UserDataModel` the user provider loaded to
  authenticate the request — `SecurityUser` keeps it — so the caller costs no query. It is the
  first argument of every use case the controller calls (§6.10). Never
  `#[CurrentUser]`, never `$this->getUser()`, never `SecurityUser` in a route's signature: the
  framework's user stops at the base controller.
- One controller per aggregate **per audience**, `final`, extends `AbstractBaseController`. Controllers
  follow the perimeters (§4.1) and no controller sits loose at the root: what the website calls
  sits at the root of its perimeter (`Controller/Training/WorkoutController.php`), the
  back-office in its `Admin/` sub-folder (`Controller/Training/Admin/AdminSetTypeController.php`).
  An audience is a set of routes sharing an authorization rule and a client, so a new one (a
  partner API, a webhook surface) is a new sub-folder, not a suffix.
- **The `Admin` prefix on the class name stays**, because `Controller\User\Admin\UserController`
  and `Controller\User\UserController` would be two classes with the same short name, imported
  side by side in a review. The public side keeps the bare name.
- Authorization is declared once in `security.yaml`'s `access_control` (`^/api/admin` →
  `ROLE_ADMIN`), not as an attribute repeated on every route. There is **no role hierarchy**:
  an account belongs to one audience, and its token opens that audience's routes only.
- **The route says whom its data is filtered on**, by the segment right after `/api`:
  - `/api/me/...` — the signed-in person's own data, filtered on them: their tasks, their
    trackers, their habits. Reads and writes alike (`POST /api/me/tasks`,
    `POST /api/me/habits/{id}/complete`). The person is never in the path: it is the token's.
    `GET /api/me` itself says who is signed in, to either front end.
  - `/api/admin/...` — the back-office, restricted to `ROLE_ADMIN`. Its sign-in
    (`/api/admin/auth/*`) is the one public exception: it hands out the admin token.
  - no prefix — data filtered on no one, the same for everybody: reference lists
    (`/api/hydration/presets`, `/api/workouts/movements`, `/api/workouts/set-types`) and the
    website's sessions (`/api/auth/*`, sign-up included). Signed in all the same, unless public.

  As soon as a response depends on the person, even by one field, it is under `/api/me`.
- **Collections are plural in the path, always**: `/api/me/planning/habits`, `/api/me/tasks`,
  `/api/workouts/movements`, `/api/admin/workouts/set-types`. Only what is one of its kind stays
  singular: `/api/me`, `/api/me/status`, `/api/me/sleep/today`, `/api/me/weight/latest`.
- **What answers a list is named in the plural too**, use case and route method alike:
  `ListHabitPlanningEntriesUseCase` / `listHabitPlanningEntries()`, `ListOverviewTasksUseCase`,
  `ListHabitSubscriptionsUseCase` — never `ListHabitPlanningUseCase` nor `ListTaskOverviewUseCase`.
- Sessions are per audience too: `/api/auth/*` for the website, `/api/admin/auth/*` for the
  back-office, each with its own refresh cookie (`RefreshTokenCookieFactory`).
- Watch out for method names `AbstractController` already defines: `getUser()` is taken, so the
  route method is `getUserAccount()`.
- **Use cases are injected as method arguments**, not constructor arguments — a controller holding
  eight use cases in its constructor instantiates all of them on every request.
- Routes are declared with `#[Route]` attributes, loaded from `Infrastructure/Controller/` with
  `format: json`. Numeric path params always carry `requirements: ['id' => '\d+']`.
- Every route carries full OpenAPI attributes: `#[OA\Tag]` on the class, `#[OA\Parameter]`,
  `#[OA\RequestBody]` and one `#[OA\Response]` per status code the endpoint can return. This is
  the published API documentation — treat it as part of the contract, not decoration.
- Status codes: `200` read/update, `201` create, `204` delete, `404` not found, `422` validation.

### 6.12 The `#[MapDataInput]` argument resolver

Rather than Symfony's native `#[MapQueryString]` / `#[MapRequestPayload]`, the blueprint ships its
own resolver, which merges **query string and JSON body** into one DataInput and produces a
uniform, loggable failure. It is ~120 lines to maintain, and it buys three things the native
attributes do not:

- **One attribute, whatever the transport.** A controller signature does not change when a filter
  moves from the query string to the body, and a single DataInput can carry both.
- **A diagnosable failure.** A mapping error logs the route, method, content type and length,
  payload keys, the serializer's reason, the missing constructor arguments and the invalid path —
  and the raw payload. That is what turns "a caller broke the contract" from a ticket into a log
  line.
- **An explicit opt-out for secrets**, via `SensitiveDataInputInterface`. Being logged is the
  default; not being logged is a declaration on the DTO, visible in review.

```php
#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class MapDataInput extends ValueResolver
{
    public function __construct(string $resolver = DataInputValueResolver::class)
    {
        parent::__construct($resolver);
    }
}
```

`DataInputValueResolver`:

1. Rejects (with `\LogicException`) any target not typed as a `DataInputInterface` — a
   programming error, not a runtime one.
2. Builds the payload as `array_replace($request->query->all(), $bodyData)`, so one DataInput
   serves both `GET ?a=1` and `POST {json}`.
3. **Trims every string in that payload, recursively**, lists included. Surrounding whitespace
   is never meaningful in a payload: a title typed with a trailing space is the same title, and
   a label of three spaces is a blank one. Doing it here, once, is what lets every DataInput and
   every validator downstream ignore the question — and what makes the value a validator accepts
   the very value the application stores. A field carrying `#[NotTrimmed]` is left exactly as
   sent; in practice that means secrets, because trimming a password silently forbids the ones
   that begin or end with a space.
4. Denormalises with `['filter_bool' => true]` **and
   `AbstractObjectNormalizer::ENABLE_TYPE_CONVERSION => true`**, because a query string carries
   strings and nothing else: `"2"` has to become the `int` the DataInput declares and `"true"` the
   `bool`. Without that flag a paginated `?perPage=2` fails to map — this is what makes one
   DataInput genuinely serve both `GET ?a=1` and `POST {json}`.
5. **Denormalises with `JsonEncoder::FORMAT` as the format, never `null`.** The serializer only
   accepts a JSON integer for a `float` property when it knows it is reading JSON
   (`AbstractObjectNormalizer::validateAndDenormalize`), so with `null` a DataInput declaring a
   `float` refuses `72` and accepts `72.0` — and `JSON.stringify(72.0)` emits `72`. Every decimal
   field in the API depends on this one argument; the regression test is
   `DataInputValueResolverTest::testItAcceptsAWholeNumberForADecimalField`, and it runs against
   the real serializer rather than a mock, because what it proves is the serializer's behaviour.
6. On failure, logs route, method, content-type, content-length, payload keys, the serializer
   reason, missing fields and invalid path — **and the raw payload, unless the DataInput
   implements `SensitiveDataInputInterface`**. Opting out is explicit; being logged is the
   default.
7. Throws `DataInputMappingException` with a generic client-facing message. Internals never leak
   to the caller.

### 6.13 Exceptions and the error contract

| Exception | Namespace | HTTP | Body |
| --- | --- | --- | --- |
| `ValidationException` | `Domain\Exception` | 422 | `{"violations": {"field": ["error_code"]}}` |
| `DataInputMappingException` | `Infrastructure\Exception` | 422 | `{"violations": "The data provided seems to be invalid."}` |
| `DataModelNotFoundException` | `Infrastructure\Exception` | 404 | `{"message": "DataModel App\\Domain\\DTO\\DataModel\\XDataModel not found"}` |
| `InvalidCredentialsException` | `Domain\Exception` | 401 | `{"message": "invalid_credentials"}` |
| `AccountDeactivatedException` | `Domain\Exception` | 403 | `{"message": "account_deactivated"}` |
| `WrongAudienceException` | `Domain\Exception` | 403 | `{"message": "wrong_audience"}` |

The two authentication answers are **domain** exceptions: refusing a sign-in is a business rule,
not a transport failure. One code covers an unknown identifier, a wrong password and an unusable
token — telling them apart would tell a stranger which accounts exist. A deactivated account gets
its own code, and only **after** the credentials checked out, so the distinction leaks nothing.
So does an account signing in to the wrong front end (`SessionAudienceRegistry`: an administrator
on the website, a user in the back-office), under the same condition.

```php
final class ValidationException extends \Exception
{
    /** @param array<string, list<string>> $violations */
    public function __construct(
        public readonly string $errorCode,
        public readonly array $violations = [],
    ) {
        parent::__construct(sprintf('Validation failed: %s', $errorCode));
    }
}
```

A single `#[AsEventListener] final readonly class ExceptionListener` maps them to responses. It is
the only place in the app that turns an exception into HTTP. Adding a new error shape means adding
a branch there, not a try/catch in a controller.

`XpGainListener`, its sibling on `kernel.response`, is the one place where the experience joins
a response: every successful write under `/api/me/` (any method but `GET`, `HEAD`, `OPTIONS`)
carries an `X-Experience` header, `{"level", "experience", "experienceIntoLevel",
"experienceForNextLevel"}`, the global progress as `GetStatusUseCase` reads it after the write
(one query). It does not know what earns: the front end compares the header with what it shows
and re-reads the status when it moved (`useExperienceSync`, mounted over the signed-in pages).
Whatever else touches experience in a response goes in that listener.

Note the asymmetry to respect: `ValidationException` is a **domain** concept (business rules
rejected the input); `DataModelNotFoundException` and `DataInputMappingException` are
**infrastructure** concepts (the transport/persistence layer could not find or parse something).
Use cases import the infrastructure ones — that is the one deliberate, documented exception to
"UseCase does not import Infrastructure".

`DataModelNotFoundException` is **always** constructed with the data model class
(`new DataModelNotFoundException(AccountDataModel::class)`), never with a free-text message: the class is what
makes the 404 bodies uniform and greppable.

### 6.14 Console commands

```php
#[AsCommand(
    name: 'billing:subscription:expire',
    description: 'Expire subscriptions whose term has ended',
)]
final class ExpireSubscriptionsCommand extends Command
{
    public function __construct(
        private readonly AccountProviderGateway $accountProviderGateway,
        private readonly ExpireSubscriptionsUseCase $useCase,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('account-reference', InputArgument::REQUIRED, 'Account reference');
        $this->addOption('dry-run', 'd', InputOption::VALUE_NONE, 'Report without writing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $account = $this->accountProviderGateway->findOneByReference($input->getArgument('account-reference'));
        if (null === $account) {
            $output->writeln('<error>Unknown account</error>');

            return Command::FAILURE;
        }

        $report = $this->useCase->execute($account->id);
        $output->writeln("<info>{$report->count} subscriptions expired</info>");

        return Command::SUCCESS;
    }
}
```

Rules: `final`, `#[AsCommand]` (never a static `$defaultName`), arguments in kebab-case, always
return `Command::SUCCESS` / `Command::FAILURE`, all business logic in the use case. A command may
loop over data models fetched from a gateway and call the use case once per item — that iteration is
the command's job. Developer-only commands go under `Command/Dev/`.

**Scheduled jobs.** A recurring job is a console command like any other, carrying
`#[AsCronTask('<cron expression>')]` from `symfony/scheduler` next to `#[AsCommand]`. The Scheduler
dispatches it through Messenger (`RunCommandMessage`), consumed by a worker running
`messenger:consume scheduler_default`. No system crontab, no hand-written Message, MessageHandler
or Schedule class: the command stays runnable by hand, and the business logic stays in its use case.

### 6.15 Outbound integrations (pluggable third parties)

When the app talks to several interchangeable third parties (payment providers, carriers, catalog
suppliers), use **tagged services + a service locator keyed by the vendor's own name**. No
`services.yaml` map to maintain, no `match` statement to grow.

```php
#[AutoconfigureTag('app.payment_http_client')]
interface PaymentHttpClientInterface
{
    /** @return ChargeDTO[] */
    public function listCharges(AccountDataModel $account, array $parameters = []): array;

    public function getBalance(AccountDataModel $account): float;

    /** The key this client is registered under — its own vendor prefix. */
    public static function getVendorPrefix(): string;
}
```

```php
final readonly class PaymentHttpClientResolver
{
    /** @param ServiceLocator<PaymentHttpClientInterface> $clients */
    public function __construct(
        #[TaggedLocator(tag: 'app.payment_http_client', defaultIndexMethod: 'getVendorPrefix')]
        private ServiceLocator $clients,
    ) {
    }

    public function get(string $name): PaymentHttpClientInterface
    {
        $name = trim(strtolower($name));
        if (false === $this->clients->has($name)) {
            throw new \InvalidArgumentException(sprintf('Unknown payment HTTP client "%s".', $name));
        }

        return $this->clients->get($name);
    }
}
```

An abstract base owns the cross-cutting concerns — authentication hook, request execution, and
**persisting one API-call log row per request, success or failure**:

```php
abstract readonly class AbstractPaymentHttpClient
{
    public function __construct(
        protected ApiLogPersisterGateway $logPersister,
        protected HttpClientInterface $httpClient,
    ) {
    }

    abstract protected function getAuthentication(AccountDataModel $account, array $parameters = []): string;

    abstract protected function sendRequest(AccountDataModel $account, string $method, string $endpoint, array $parameters = []): array;

    protected function requestWithLog(AccountDataModel $account, string $method, string $endpoint, array $parameters = []): ResponseInterface
    {
        $log = new ApiLogDataModel();
        $log->endpoint = $endpoint;

        try {
            $response = $this->httpClient->request($method, $endpoint, $parameters);
            $log->statusCode = $response->getStatusCode();
            $log->response = $response->getContent();
            $this->logPersister->create($log);

            return $response;
        } catch (\Exception $exception) {
            $log->statusCode = $exception->getCode();
            $log->response = $exception->getMessage();
            $this->logPersister->create($log);

            throw $exception;
        }
    }

    protected function validateContract(AccountDataModel $account, string $contractName, array $payload): void
    {
        // JSON-Schema check of the third-party response against schemas/…
    }
}
```

Each vendor then contributes three classes and nothing else:

1. `<Vendor>HttpClient` — endpoints, auth, pagination.
2. `<Vendor>DTOFactory` implementing `<Integration>DTOFactoryInterface` — translates the vendor's
   payload into the app's own `…DTO`, **returning `null` and logging on a malformed record**
   rather than throwing, so one bad row does not abort an import of ten thousand.
3. A row of tests with a recorded payload fixture under `fixtures/<Integration>Mock/`.

Adding a vendor requires **zero configuration changes**.

Third-party payload shapes live in `Infrastructure/DTO/<Integration>/` and never escape
Infrastructure — a use case receives data models or app DTOs, never a vendor's shape.

### 6.16 Inbound events (pluggable handlers)

The same tagged-service pattern, applied to an inbound event bus. One endpoint receives every
event; a finder routes it; a JSON Schema validates the body before the handler runs.

```php
#[AutoconfigureTag('app.domain_event_handler')]
interface DomainEventHandlerInterface
{
    /** The event name this handler owns — the finder's index key. */
    public static function getSupportedEventName(): string;

    /** JSON Schema file (relative to the schema folder) describing the event body. */
    public static function getSchemaFile(): string;

    public function handle(EventEnvelopeInput $event): void;
}
```

```php
final readonly class DomainEventHandlerFinder
{
    /** @var array<string, DomainEventHandlerInterface> */
    private array $handlersByEventName;

    /** @param iterable<DomainEventHandlerInterface> $handlers */
    public function __construct(
        #[AutowireIterator('app.domain_event_handler')] iterable $handlers,
    ) {
        $handlersByEventName = [];
        foreach ($handlers as $handler) {
            $eventName = $handler::getSupportedEventName();
            if (true === isset($handlersByEventName[$eventName])) {
                throw new \LogicException(sprintf('Two handlers declare the same event "%s".', $eventName));
            }
            $handlersByEventName[$eventName] = $handler;
        }

        $this->handlersByEventName = $handlersByEventName;
    }

    public function findByEventName(string $eventName): ?DomainEventHandlerInterface
    {
        return $this->handlersByEventName[$eventName] ?? null;
    }
}
```

The consuming use case:

```php
public function execute(EventEnvelopeInput $event): SimpleReportDataOutput
{
    $this->envelopeValidator->validate($event);

    $handler = $this->handlerFinder->findByEventName($event->name);
    if (null === $handler) {
        $this->logger->info("Event {$event->name} is not consumed by this service.", [
            'event_id' => $event->id, 'source' => $event->source, 'event_name' => $event->name,
        ]);

        return new SimpleReportDataOutput(sprintf('Event "%s" ignored', $event->name));
    }

    $this->schemaValidator->validate($handler::getSchemaFile(), $event->body);

    $handler->handle($event);

    return new SimpleReportDataOutput("Event {$event->name} is processed.");
}
```

Key decisions to carry over:

- **An unknown event is acknowledged, not rejected.** Buses usually filter on source, not name, so
  the service receives events it does not care about. Returning 2xx with an "ignored" report keeps
  them from being redelivered forever.
- **A handler is the single source of truth for its event**: the name it answers to and the schema
  its body must match are both static methods on the handler class.
- Duplicate registrations fail at container compile time, not at runtime.
- Event names are versioned strings held in a `Registry`:
  `'event.account.account-created.v1'`.
- Handlers that share a topic extract an `Abstract<Topic>EventHandler` for the common payload
  extraction.
- Schemas live in `schemas/import/<event-name>.json`, one file per event **version**.

### 6.17 Domain services

Business logic that is neither a use case (no orchestration, no persistence) nor a validator lives
in `Domain/<Perimeter>/<Name>.php` as a `final readonly` class with a verb-ish or
predicate-ish public method. **This is the one family with no mandatory suffix** — the class name
states the concept (`SubscriptionEligibility`, `RenewalSchedule`), and a `…Service` suffix would
add nothing. In exchange, the folder is not free: `<Perimeter>` must be the perimeter (§4.1) of
the aggregate the service serves, so `Domain/Planning/PlanningRule.php`, never a folder named after some
unrelated neighbour.

```php
final readonly class SubscriptionEligibility
{
    public function __construct(
        private LoggerInterface $logger,
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function isRenewable(SubscriptionDataModel $subscription): bool { /* … */ }
}
```

These are the one place in `Domain/` that may take PSR interfaces (`LoggerInterface`,
`CacheItemPoolInterface`, `ClockInterface`) — abstractions, not framework. They are tested like
use cases if they touch I/O, like validators if they are pure.

### 6.18 DataTransformers

**A DataTransformer changes a value's format, never its concept.** A `DateTimeImmutable` that
becomes `"2026-09-18T07:00:00+02:00"` is still a date; `"23:30"` that becomes `1410` minutes since
midnight is still a time of day. What goes in and what comes out are the same thing, written
differently. Working out another thing from one or several sources — two instants into a
duration, a 1RM and a share into a load — is not a format: it is an **Evaluator** (§6.20).

**Which of the two an operation needs is asked to the project owner, every time, with the
analysis that leads to an answer**: what goes in, what comes out, whether the concept changes,
whether there is arithmetic and more than one source. The goal is for that judgement to become
ours; until the owner says so, it is theirs.

Two families with the **same suffix but different roles and different layers**. The distinction is
not cosmetic: it is what keeps `Domain/` free of `Infrastructure/` imports.

| | `Domain/DataTransformer/` | `Infrastructure/DataTransformer/` |
| --- | --- | --- |
| Role | format a value **we own** for output | parse / sanitise a value **someone else sent us** |
| Purity | pure static functions, scalars in, scalars out, no dependency | may use libraries, may log, may know a vendor's quirks |
| Typical | `DateDataTransformer::dateToString()`, `MoneyDataTransformer::toMinorUnits()` | `HtmlDataTransformer::sanitize()`, `VendorPayloadDataTransformer::normalise()` |
| Referenced from | OutputFactories, validators, domain services | vendor DTO factories, HTTP clients, denormalisers |
| May be imported by Domain | **yes** | **never** |

```php
// src/Domain/DataTransformer/DateDataTransformer.php
final readonly class DateDataTransformer
{
    /** The one date format the API speaks: ISO 8601 with offset. */
    public const string FORMAT = 'Y-m-d\TH:i:sP';

    public static function dateToString(?\DateTimeInterface $date): ?string
    {
        return $date?->format(self::FORMAT);
    }
}
```

Rules:

- Methods are `public static`, pure, and named `<from>To<To>` (`dateToString`, `floatToString`).
- **One transformer per value type, one behaviour per value type.** Two classes formatting dates
  differently is the bug this split exists to prevent — the format lives in a single `const`.
- If you catch yourself wanting an `Infrastructure` transformer inside an OutputFactory, the
  function is pure and belongs in `Domain/`. Move it.

### 6.19 Contract gateways

A provider or a persister stands in for the storage. **A contract gateway stands in for any other
dependency the Domain cannot do without but must not hold** — hashing a password, signing a token,
drawing randomness: `Domain/Gateway/Contract/<Name>ContractGateway.php`, implemented in the
`Infrastructure/` folder of its concern (`Security/`, `HttpClient/`…).

```php
// src/Domain/Gateway/Contract/PasswordHasherContractGateway.php — what the Domain needs
interface PasswordHasherContractGateway
{
    public function hash(string $plainPassword): string;

    public function verify(string $hash, string $plainPassword): bool;
}

// src/Infrastructure/Security/PasswordHasher.php — how it is done
final readonly class PasswordHasher implements PasswordHasherContractGateway { /* … */ }
```

The ones today: `PasswordHasherContractGateway`, `AccessTokenIssuerContractGateway` and
`RefreshTokenGeneratorContractGateway`, implemented in `Infrastructure/Security/`;
`DayClockContractGateway` — what « today » is, and how a moment is stored — implemented in
`Infrastructure/Clock/`.

Rules:

- **Each new contract gateway is validated explicitly with the project owner before it is
  written.** It is the kind that fits almost anything, and so the one that would grow into a
  bucket: first check that the need is not a provider, a persister, a domain service (§6.17) or
  an event handler (domain-events.md), then propose it, then wait.
- Named after what it does for the Domain (`PasswordHasher`, `AccessTokenIssuer`), never after the
  vendor or the library behind it. The implementation takes the bare name, without the suffix.
- Exactly one implementation, so autowiring binds it without a `services.yaml` alias — same rule
  as the other gateways. Two implementations mean the contract is doing two jobs.
- A use case depends on the gateway only. It must be substitutable in a unit test with a mock
  and nothing else.
- **No framework interface ever reaches a data model to make this work.** When the vendor's API
  demands an object of its own (`PasswordAuthenticatedUserInterface`, `UserInterface`), the
  adapter is an Infrastructure class built from the data model (`SecurityUser::fromDataModel()`),
  never the data model itself.

### 6.20 Evaluators

**An Evaluator works out a new value from one or several sources**: it aggregates what it is
given, applies arithmetic to it, and what comes out is another concept than what went in — a
load recommended from a 1RM, a share of it and the kind of movement
(`PrescribedLoadEvaluator`); a duration from two instants (`DurationEvaluator`); experience by
stat from everything a task, a habit day or a workout is made of (`…XpEvaluator`). A change of
format is a DataTransformer (§6.18), not an Evaluator — and which one is needed is asked to the
project owner each time, with the analysis (§6.18).

`Domain/Evaluator/<Perimeter>/<Concept>Evaluator.php` — at the root of `Domain/Evaluator/` when
several perimeters share it — `final readonly`, **one public method, `evaluate()`**, taking its
sources and answering the value; `null` when a source it needs is missing. Its figures — steps,
rates, bonuses — are its private constants: no other class holds them.

**An evaluator is a service, injected where it is needed — never static**, even when its
sources are all in its arguments: some evaluators read a gateway or the clock, or hand their result
to a factory, and all of them are used the same way.

```php
final readonly class PrescribedLoadEvaluator
{
    public function evaluate(MovementDataModel $movement, ?float $percentageOfOneRepMax, ?float $estimatedOneRepMax): ?float { /* … */ }
}

$set->weightInKilograms = $this->prescribedLoadEvaluator->evaluate($movement, $source->percentageOfOneRepMax, $oneRepMax);
```

The ones today: `PrescribedLoadEvaluator` and `NextPositionEvaluator` — the position the next
block, movement or set takes among its siblings, in a routine or a workout — in
`Domain/Evaluator/Training/`; `LevelProgressEvaluator` — where an amount of experience stands on
the level curve — and the experience evaluators in `Domain/Evaluator/Gamification/`;
`BookRatingEvaluator` — a book's readers' rating from their ratings — in
`Domain/Evaluator/Library/`; `DurationEvaluator` at the root.

**When what it works out is several values that only mean something together**, it answers a
value object (§6.21), built through that value object's factory: the evaluator does the arithmetic,
the factory builds — as `LevelProgressEvaluator` hands its figures to
`LevelProgressValueObjectFactory`, and the experience evaluators theirs to
`ExperienceGainDataModelFactory`.

- It decides how much, never when: whether to ask it is the caller's call.
- Tested on its own, like a domain service: unit tests, every branch of its arithmetic.

#### Experience evaluators

The experience evaluators are evaluators like the others, in `Domain/Evaluator/Gamification/`, with
two particulars: they answer the experience gains a source earns — data models built through
`ExperienceGainDataModelFactory`, not a scalar — and they share one interface,
`XpEvaluatorInterface`.

**Every experience computation lives in an evaluator, and nowhere else.** Each kind of thing that
earns experience — a task, a habit day, a workout — has its own
`Domain/Evaluator/Gamification/<Source>XpEvaluator.php`, `final readonly`, implementing
`XpEvaluatorInterface`. Its one method, `evaluate()`, takes the source and answers the
experience gains it earns, built but not persisted; `[]` when it earns nothing.

```php
/** @template T of DataModelInterface */
interface XpEvaluatorInterface
{
    /**
     * @param T $source
     *
     * @return list<ExperienceGainDataModel>
     */
    public function evaluate(DataModelInterface $source): array;
}

/** @implements XpEvaluatorInterface<TaskDataModel> */
final readonly class TaskXpEvaluator implements XpEvaluatorInterface { /* … */ }
```

Rules:

- **The evaluator decides how much and where; it never decides when.** Whether a write earns
  (a task completed, a habit day kept) or takes back (reopened, unticked) is the event handler's
  call, from the event; the evaluator is asked once the answer is yes. That is why it answers
  even for a task not done yet — what it *would* earn, which the task's line shows.
- It does the whole computation, whatever it needs to read: a habit day's run is counted inside
  `HabitXpEvaluator`, from its gateways, not by the handler before calling it.
- The amounts, bonuses and stat rules are private constants of the evaluator. No other class
  holds an experience figure; one that needs it — an OutputFactory showing `+N XP` — asks the
  evaluator and sums the gains.
  **One exception**: a figure shown with no source to evaluate — what a level of mental arithmetic
  earns per right answer, its daily ceiling — is a public constant of its evaluator
  (`ArithmeticXpEvaluator::AMOUNT_BY_LEVEL`, `DAILY_CEILING`), read from there and never copied.
- Building the gain data model is not its job: it hands owner, stat, amount and instant to
  `ExperienceGainDataModelFactory`, one `buildFor<Source>()` per source, which links the gain to
  what earned it.
- One evaluator per source type, never one evaluator switching on the source's class. The
  `@template` keeps PHPStan narrowing `$source` to the evaluator's own type; PHP's signature
  stays on `DataModelInterface`, which the interface requires.
- Tested like a domain service: unit tests, gateways stubbed when it reads any.

### 6.21 Value objects

**A value object is a value the Domain works out and passes around, never persisted**: several
fields that only mean something together — a night's two instants — returned by one rule.
`Domain/DTO/ValueObject/<Noun>ValueObject.php`, `final readonly`, its fields promoted by the
constructor and nothing else (§6.0): no method, no static named constructor.

```php
// src/Domain/DTO/ValueObject/SleepWindowValueObject.php
final readonly class SleepWindowValueObject
{
    public function __construct(
        public DateTimeImmutable $bedtimeAt,
        public DateTimeImmutable $wakeUpAt,
    ) {
    }
}
```

**It is built by its factory**,
`Domain/Factory/ValueObjectFactory/<Noun>ValueObjectFactory.php`, `final readonly`, one
`buildOne(…)`. When building it *is* the rule — two times of day and a waking day made into a
night's two instants — the rule lives in the factory (`SleepWindowValueObjectFactory`). When its
figures come out of arithmetic, an Evaluator works them out and hands them to the factory, which
only builds (`LevelProgressEvaluator`, `LevelProgressValueObjectFactory`, §6.20). Whoever needs the value — a use case, a validator, a
fixture — injects the factory; nobody calls the value object's constructor but its factory.

Rules:

- **Not a second data model.** A value object that ends up copied field by field into a data
  model is fine; one that mirrors a data model to carry it elsewhere is not — pass the data model.
- **A figure derived from a value object is not a method on it.** It is an Evaluator (§6.20) —
  the night's duration is `DurationEvaluator::evaluate()` — or, when it is its construction rule,
  its factory's.
- Its factory is tested on its own, like a domain service: unit tests, the rule's every branch.

### 6.22 Generators

**A Generator draws something new at random, by its rules**: what comes out is not worked out
from sources — an Evaluator's job (§6.20) — but chosen by chance within the bounds the rules set,
and then shaped to obey them. A calculation to solve at a level of mental arithmetic
(`EquationGenerator`): operations, numbers, parentheses, a result that is whole or has one decimal.

`Domain/Generator/<Perimeter>/<Concept>Generator.php`, `final readonly`, **one public method,
`generate()`**, taking what the draw depends on and answering what it drew. Its rules — ranges,
operations, how many tries — are its private constants, or read from the perimeter's registry when
others need them too.

- **Chance is injected, never called.** It takes PHP's `Random\Randomizer` in its constructor —
  never `rand()`, `mt_rand()`, `random_int()` or `shuffle()` —, so a test hands it one seeded with
  `Random\Engine\Mt19937` and gets the same draw every time.
- **It answers a data model through its factory, or a value object through its**, like an
  Evaluator: building is not its job.
- It decides what is drawn, never when: whether to draw is its caller's call.
- Tested on its own, like a domain service: unit tests, many draws of a seeded randomizer, each
  checked against every rule — not one expected value.

---

## 7. Code style

Enforced by PHP-CS-Fixer (`@PSR12` + `@Symfony` + `declare_strict_types`, risky rules allowed) and
PHPStan level 8. Rules the tools cannot enforce, enforced by review:

1. **`declare(strict_types=1);`** in every file, on the line after `<?php`.
2. **`final` by default.** Exceptions: data models (Doctrine proxies), abstract classes, interfaces,
   traits. `readonly` whenever the class holds only injected dependencies — so every use case,
   validator, factory, persister-free service is `final readonly`.
3. **Yoda comparisons, always strict, always explicit.** The constant goes on the left:
   ```php
   if (true === $isActive) { }      // good
   if (null === $account) { }       // good
   if (false === empty($violations)) { }  // good
   if ($isActive) { }               // rejected
   if ($isActive === true) { }      // rejected
   if (!$isActive) { }              // rejected — use false === $isActive
   ```
   This applies to **every** type, not just booleans.
4. **No getters/setters on data models and DTOs.** Public properties.
5. **Constructor property promotion** for dependencies and for readonly DTOs; plain declared
   properties for mutable output DTOs.
6. **Full PHPDoc generics.** PHPStan level 8 means every `array` gets a shape:
   `@return list<SubscriptionDataModel>`, `@param array<string, mixed> $parameters`,
   `@var Collection<int, InvoiceDataModel>`. Annotate `@throws` on anything that throws.
7. **Typed constants**: `public const string ERROR_CODE = '…';`
8. Comments explain **why**, in English, and are welcome on non-obvious columns, deliberate
   deviations and workarounds. Do not narrate what the code says.
9. Mark superseded code `@deprecated <what to use instead>` and keep a migration note. Do not
   silently leave two ways to do the same thing (see §14).

---

## 8. Dependency injection conventions

`../config/services.yaml` stays almost empty. The default block autowires and autoconfigures
everything under `../../../src`:

```yaml
services:
    _defaults:
        autowire: true
        autoconfigure: true

    Psr\Clock\ClockInterface: '@Symfony\Component\Clock\NativeClock'
    Symfony\Component\Clock\NativeClock: ~

    App\:
        resource: '../src/'
        exclude:
            - '../src/Kernel.php'
```

Only three things justify an explicit entry:

1. **Scalar/parameter arguments** — `$bucket: '%env(AWS_S3_BUCKET)%'`,
   `$schemaFolder: '%kernel.project_dir%/%events_schema_folder%'`.
2. **Third-party classes** that cannot be autowired (SDK clients, factories).
3. **Interface → implementation aliases** where more than one implementation exists. If you find
   yourself writing one for a Gateway, the gateway is wrong: split it.

Parameters live in `../config/config.yaml`, imported by `services.yaml`, and always read from env
vars. Never hardcode an environment-dependent value in `services.yaml`.

Interchangeable implementations use `#[AutoconfigureTag]` on the interface plus `#[TaggedLocator]`
or `#[AutowireIterator]` at the consumer — never a hand-maintained YAML map.

---

## 9. Tests

Two suites in `../phpunit.xml`, both run inside the dedicated test containers against a **real
MySQL**. `dama/doctrine-test-bundle` is registered as a PHPUnit extension and wraps every test
method in a transaction that is rolled back on teardown, so tests are isolated without truncating.

```
tests/
├── bootstrap.php
├── Unit/           # mirrors src/ exactly
└── Integration/
    ├── LoadFixturesTrait.php
    └── …           # mirrors src/; seed data comes from src/Fixtures/
```

**Test paths mirror source paths.** `src/UseCase/Subscription/CreateSubscriptionUseCase.php` →
`tests/Integration/UseCase/Subscription/CreateSubscriptionUseCaseTest.php`.

### 9.1 Mandatory coverage

| Source class | Test kind | Location |
| --- | --- | --- |
| every concrete `App\UseCase\…UseCase` | **integration** | mirrored path |
| every concrete `App\Domain\Validation\Validator\…Validator` | **unit** | mirrored path |
| every `…Constraint` | unit | mirrored path |
| every `…Factory` | unit | mirrored path |
| every `…HttpClient` | integration, with a recorded payload fixture | mirrored path |
| every `…EventHandler` | integration | mirrored path |

These are hard requirements, checked in review. Everything else is tested when it carries risk.

### 9.2 Unit tests (validators)

Extends `PHPUnit\Framework\TestCase`. Gateways are `$this->createMock(...)`. The real
`symfony/validator` is built with `Validation::createValidatorBuilder()->enableAttributeMapping()`
so the attribute constraints are genuinely exercised.

Required methods:

1. **happy path** — no exception;
2. **one method per violation rule** — each error code has its own test;
3. **one accumulation test** — several rules broken at once produce **one**
   `ValidationException` containing **all** the violations. This is the test that stops someone
   "optimising" the validator into failing fast.

```php
public function testItAccumulatesEveryViolation(): void
{
    try {
        $this->validator->validate(new CreateSubscriptionDataInput(
            accountReference: '',
            planCode: '',
            discountRate: 9999.0,
        ), []);
        self::fail('Expected ValidationException');
    } catch (ValidationException $exception) {
        self::assertSame(CreateSubscriptionValidator::ERROR_CODE, $exception->errorCode);
        self::assertArrayHasKey('accountReference', $exception->violations);
        self::assertArrayHasKey('planCode', $exception->violations);
        self::assertArrayHasKey('discountRate', $exception->violations);
    }
}
```

Other rules:

- Add `#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]` on the class when
  mocks only stub. Drop it and use `expects(self::once())` when call counts matter.
- **Do not** unit-test the runtime input-type guard — the typed signature is PHP's job.
- Readonly DataInputs needing adversarial values that the constructor forbids are built with
  `(new \ReflectionClass(XDataInput::class))->newInstanceWithoutConstructor()` and every property
  set by reflection. `setValue` on an already-constructed readonly property is rejected by PHP 8.4.

### 9.3 Integration tests (use cases)

Extends `KernelTestCase`, pulls the use case **and the gateways** from `self::getContainer()`
(the test container exposes private services).

**One use case, one test class.** `XUseCase` is tested by `XUseCaseTest`, at the mirrored path,
and nowhere else: no `…BackOfficeTest` or `WorkoutTest` gathering the use cases of a screen or a
perimeter. A test belongs to the use case whose behaviour it proves; the other use cases it calls
are the arrangement (start a workout before adding a block to it) or the observation (read the
board to see the records an update rebuilt).

**A rule is tested where it fires.** A refusal is tested in the class of the use case that raises
it, whoever manages the object it is about: "a deactivated movement can no longer be added to a
workout" is an `AddWorkoutBlockUseCaseTest`, "a movement cannot take an inactive family" a
`CreateMovementUseCaseTest` — the deactivation is only the arrangement. What follows from a
write through an event is the exception: the use case proves it raised the event, the handler's
own test proves what follows (*Events* below).

What several classes of a perimeter share — a `start()`, an `addBlock()`, the fixtures they load — goes in a `<Perimeter>TestTrait`
next to them, never in a parent class.

```php
final class CreateSubscriptionUseCaseTest extends KernelTestCase
{
    use LoadFixturesTrait;

    private CreateSubscriptionUseCase $useCase;
    private SubscriptionProviderGateway $subscriptionProviderGateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = $this->getContainer()->get(CreateSubscriptionUseCase::class);
        $this->subscriptionProviderGateway = $this->getContainer()->get(SubscriptionProviderGateway::class);

        $this->loadFixtures(AccountFixtures::class, PlanFixtures::class);
    }

    public function testItCreatesSubscription(): void
    {
        $output = $this->useCase->execute(new CreateSubscriptionDataInput(
            accountReference: 'acc-1',
            planCode: 'standard',
        ));

        self::assertSame('standard', $output->planCode);
        self::assertFalse($output->isActive);

        // Re-read through the gateway: assert it was really persisted.
        $subscription = $this->subscriptionProviderGateway->findOneById($output->id);
        self::assertNotNull($subscription);
        self::assertSame('standard', $subscription->planCode);
    }

    public function testItRejectsDuplicateReference(): void
    {
        $this->useCase->execute(new CreateSubscriptionDataInput(accountReference: 'acc-1', planCode: 'standard'));

        try {
            $this->useCase->execute(new CreateSubscriptionDataInput(accountReference: 'acc-1', planCode: 'standard'));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(CreateSubscriptionValidator::ERROR_CODE, $exception->errorCode);
            self::assertArrayHasKey('reference', $exception->violations);
        }
    }
}
```

Rules:

- **Happy path asserts the returned DataOutput *and* re-reads through the relevant
  `…ProviderGateway`** to prove persistence and derived state.
- **One test method per validation / not-found / unauthorized branch.** Use `try/catch` and
  inspect `$exception->violations` and `$exception->errorCode`; bare `expectException()` is too
  coarse — it passes when the wrong rule fires.
- **Conflict scenarios are set up by an in-test `execute(...)` call, never by fixtures.** Every
  test is self-contained and readable on its own.
- Test method names are sentences: `testItRejectsDuplicateReference`,
  `testItDeactivatesSiblingsOnActivate`.

**Query budgets.** In the test environment a DBAL middleware
(`tests/Integration/Doctrine/QueryCountingMiddleware`, wired in `config/packages/query_count.yaml`
under `when@test`) counts every statement sent — savepoints aside, the test bundle's doing.
`QueryCountTrait` reads it:

- **Every use case has a budget test**, `test<Action>StaysWithinItsQueryBudget`:
  `assertQueryCountAtMost($arrange, $act)` measures one call against `DEFAULT_MAX_QUERIES` (5,
  at most). A use case that needs more says it on the spot — `max: 7` and a line saying why (an
  insert per child it creates, a synchronous handler) — and a reviewer reads that line. Never a
  ceiling raised to swallow a query per item: that is a bug, fixed in the code (§6.2).
- **Every `List…` use case also has a growth test**, `test<…>DoesNotGrowWith<Them>`:
  `assertQueryCountDoesNotGrow($arrange, $act, $grow)` measures the call, lets `$grow` add to
  what it lists, measures again; the count must not move. The test checks on the two answers
  that the list did grow — a growth test over a list that stayed the same proves nothing.
- A measure starts from an **empty entity manager**: what the test loaded beforehand would answer
  the lazy loads and hide them. So `$arrange` loads what the call takes — the caller first, the
  way the firewall does before the controller — uncounted, and `$act` makes the one call, with
  ids captured rather than data models loaded earlier.
- The case measured is a representative one — several items, the collections an output reads —
  never an empty one, which costs nothing whatever the code does.

```php
public function testListingTheWorkoutsDoesNotGrowWithThem(): void
{
    [$fewer, $more] = $this->assertQueryCountDoesNotGrow(
        fn () => $this->currentUser($this->idOf($this->alice)),
        fn (UserDataModel $currentUser) => $this->useCase(ListWorkoutsUseCase::class)->execute($currentUser, new ListWorkoutsDataInput()),
        fn () => $this->finish($this->addDoneSet($this->addBlock($this->start(), MovementFixtures::PUSH_UP), new AddWorkoutSetDataInput(reps: 10))),
    );

    self::assertCount(count($fewer->items) + 1, $more->items);
}
```

**Events: the use case says it, its handler does it.** In the test environment the dispatcher is
`tests/Integration/Event/RecordingEventDispatcher` (wired in `config/packages/event_recording.yaml`
under `when@test`): it records every event raised and runs no handler. Why:

- a use case test proves the use case — its write, its answer, the event it raises. With the
  handlers running, it also proved theirs: a set's write measured 35 queries of which 31 were
  its handlers', and one handler's regression failed a dozen use case tests far from its code;
- each handler is tested once, on its own, against its own budget — not again through every use
  case whose write reaches it.

So:

- **A use case whose write raises an event asserts it**, through `RecordedEventsTrait`:
  `assertEventRaised(XEvent::class)` hands the one event back, and the test checks what it
  carries — what its handlers read: the set written, the day holding every drink, the owner and
  movements read before a delete. A call that writes nothing says nothing: `assertNoEventRaised()`.
  A use case test never asserts what a handler wrote — a summary, a record, a habit kept.
- **Every handler has its own test class**, `tests/Integration/Infrastructure/EventHandler/<Perimeter>/XEventHandlerTest`,
  with `EventHandlerTestTrait`: the state laid out as production leaves it, handlers on
  (`withHandlers(…)`); the write made through its use case, handlers off; and the event it raised
  handed to the one handler under test — `handle($this->eventRaisedBy(XEvent::class, fn () => …))`.
  The assertions are on what the handler wrote. Its **budget test** puts the write in `$arrange`
  and `handle` in `$act`, so it counts the handler alone.
- **The fixtures run the handlers** (`LoadFixturesTrait`): a seeded workout has its summary and
  its records, as a request would have left it.
- `withHandlers(…)` is for an arrangement that needs what the handlers write — a growth test
  growing the records board — never for the call a test is about.
- **The wiring has one test**, `SynchronousEventDispatcherTest`: which handlers the container hands
  each event to, against the table of [domain-events.md](domain-events.md). A new event or handler
  changes both.

```php
// The use case: it wrote, and it said so.
public function testRemovingASetRaisesItsEvent(): void
{
    $workout = $this->addDoneSet($this->benchWorkout(), new AddWorkoutSetDataInput(reps: 5, weightInKilograms: 70.0));
    $this->forgetRaisedEvents();

    $this->useCase(DeleteWorkoutSetUseCase::class)->execute($this->currentUser($this->aliceId), $workout->id, $this->lastSet($workout)->id);

    $event = $this->assertEventRaised(WorkoutSetDeletedEvent::class);
    self::assertSame($this->movementId(MovementFixtures::BENCH_PRESS_BARBELL), $event->movement->id);
}

// Its handler: what follows.
public function testRemovingASetHandsTheRecordBack(): void
{
    $workout = $this->withHandlers(fn () => $this->addDoneSet($this->benchWorkout(), new AddWorkoutSetDataInput(reps: 5, weightInKilograms: 70.0)));

    $this->handle($this->eventRaisedBy(WorkoutSetDeletedEvent::class, fn () => $this->useCase(DeleteWorkoutSetUseCase::class)->execute(
        $this->currentUser($this->aliceId), $workout->id, $this->lastSet($workout)->id,
    )));

    self::assertSame(60.0, $this->current($this->board(), MovementFixtures::BENCH_PRESS_BARBELL, Kind::MAX_WEIGHT_FOR_REPS, 1.0));
}
```

### 9.4 Fixtures in tests

A test names the fixture classes it needs; `LoadFixturesTrait` runs exactly those, in dependency
order, against the test database.

```php
trait LoadFixturesTrait
{
    /**
     * @param class-string<FixtureInterface> ...$fixtureClasses
     */
    private function loadFixtures(string ...$fixtureClasses): void
    {
        $container = self::getContainer();
        $entityManager = $container->get('doctrine.orm.entity_manager');

        $loader = new Loader();
        foreach ($fixtureClasses as $fixtureClass) {
            $loader->addFixture($container->get($fixtureClass));
        }

        // DELETE, never TRUNCATE: MySQL implicitly commits around TRUNCATE, which would break
        // out of the transaction dama/doctrine-test-bundle wraps this test method in.
        $purger = new ORMPurger($entityManager);
        $purger->setPurgeMode(ORMPurger::PURGE_MODE_DELETE);

        (new ORMExecutor($entityManager, $purger))->execute($loader->getFixtures());

        $entityManager->clear();
    }
}
```

```php
protected function setUp(): void
{
    parent::setUp();

    $this->useCase = $this->getContainer()->get(CreateSubscriptionUseCase::class);
    $this->subscriptionProviderGateway = $this->getContainer()->get(SubscriptionProviderGateway::class);

    $this->loadFixtures(AccountFixtures::class, PlanFixtures::class);
}
```

Four consequences to design around:

1. **Fixtures are reloaded for every test method** — the rollback undid them. Keep each fixture
   class small and focused so a test can pick only what it needs.
2. **The purge runs in DELETE mode**, for the `TRUNCATE` reason above. DELETE leaves
   `AUTO_INCREMENT` counters untouched, so ids differ from one test method to the next.
3. **Therefore a test never hardcodes an id.** It reaches its seed rows through the fixture's
   references (`$this->getReference(AccountFixtures::ACME, AccountDataModel::class)`) or through a
   gateway lookup on a business key. This is the main practical gain over a YAML fixture DSL,
   where fixed ids were the only way to find anything again.
4. **Fixtures are resolved from the container**, by `ContainerFixtureLoader` (a `Loader` whose
   `createFixture()` asks the container). Doctrine's own loader instantiates with `new $class()`,
   which cannot work once a fixture writes through a persister gateway. The side benefit: a
   `DependentFixtureInterface` dependency is pulled in and wired for free, so a test names the
   fixture it cares about and its dependencies come along.

If a test genuinely needs a fixed id — a URL asserted verbatim, a legacy contract — set it with an
assigned generator on that data model's metadata inside the fixture, and say in a comment why.

---

## 10. Fixtures

Seed data is **plain PHP**, through `doctrine/doctrine-fixtures-bundle` — no YAML DSL, no
external fixture library. One class per aggregate in `src/Fixtures/<Noun>Fixtures.php`:

```php
<?php

declare(strict_types=1);

namespace App\Fixtures;

use App\Domain\DTO\DataModel\AccountDataModel;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class AccountFixtures extends Fixture
{
    public const string ACME = 'account-acme';

    public function load(ObjectManager $manager): void
    {
        $account = new AccountDataModel();
        $account->reference = 'acme';
        $account->name = 'Acme Inc.';
        $account->isActive = true;

        $manager->persist($account);
        $manager->flush();

        $this->addReference(self::ACME, $account);
    }
}
```

```php
final class SubscriptionFixtures extends Fixture implements DependentFixtureInterface
{
    /** @return array<class-string<FixtureInterface>> */
    public function getDependencies(): array
    {
        return [AccountFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $subscription = new SubscriptionDataModel();
        $subscription->account = $this->getReference(AccountFixtures::ACME, AccountDataModel::class);
        // …
    }
}
```

Why PHP rather than a YAML fixture library:

- fixtures are typed, so a renamed property breaks at static-analysis time instead of at load
  time — PHPStan level 8 covers them like any other code;
- they are refactored by the IDE along with the data models;
- ordering is explicit through `DependentFixtureInterface`, not implicit through filenames;
- cross-fixture wiring goes through named references (`addReference` / `getReference`) instead of
  string ids, which is what lets tests stop depending on `AUTO_INCREMENT` values;
- one less bundle, one less DSL to learn, and no gap between what the ORM accepts and what the
  DSL can express.

Rules:

- `final`, one class per aggregate, named `<Noun>Fixtures`.
- Reference keys are `public const string` on the fixture that creates the row — that constant is
  the contract other fixtures and tests use.
- A constant **only a test reads** — how many rows were seeded, an expected total — lives in the
  test, not on the fixture. The fixture carries what it uses itself to build its rows, and its
  reference keys; nothing else.
- Group them with `FixtureGroupInterface` when the dev environment needs a subset
  (`doctrine:fixtures:load --group=demo`).
- They are autoconfigured (`doctrine.fixture.orm`); no `services.yaml` entry.
- Loading is `make load-fixtures`, never `doctrine:fixtures:load` typed by hand — and never
  against anything but the dev or test database.

Recorded third-party payloads, sample inbound events and CSV feeds are **not** Doctrine fixtures:
they stay as files under `fixtures/` at the repository root, shared between the dev environment
and the integration tests — one recording, two consumers.

---

## 11. Configuration

```
config/
├── bundles.php                  # explicit bundle list with per-env flags
├── config.yaml                  # app parameters, all sourced from env vars
├── services.yaml                # imports config.yaml; see §8
├── routes.yaml                  # controller resource, format: json
├── routes/{dev,prod}/…          # env-specific routes (API docs exposure)
└── packages/
    ├── <bundle>.yaml            # shared config
    └── {dev,test,prod}/<bundle>.yaml   # env overrides
```

**One mapping override is mandatory.** Doctrine defaults to `src/Entity` with the `App\Entity`
prefix; point it at the data models instead, or nothing is mapped:

```yaml
# config/packages/doctrine.yaml
doctrine:
    orm:
        mappings:
            App:
                type: attribute
                dir: '%kernel.project_dir%/src/Domain/DTO/DataModel'
                prefix: 'App\Domain\DTO\DataModel'
                alias: App
```

**Environment variables.** Document the loading order in `../docs/env_vars.md` and keep it true:

1. `../.env` — the **canonical, complete list**, with a local-dev default for every variable. This
   file is the inventory; a variable that is not in it does not exist.
2. `../docker-compose.yml` — per-container overrides (notably the `app-test` / `mysql-test` pair,
   which point at a dedicated database so tests never touch the working one).
3. Deployment HCL/Terraform per environment, then a secrets file — for stage/prod.

Each step overrides the previous one. New variable → add it to `../.env` first, always.

---

## 12. Database and migrations

- Schema changes ship as Doctrine migrations in `migrations/Version<UTCtimestamp>.php`. Never
  `doctrine:schema:update` outside a scratch database.
- Table names are snake_case singular (`subscription`, `account_plan`).
- **Regenerate the schema documentation on every migration** and commit it alongside:
  `docs/dev/database-schema.html` (an HTML dump of the full schema) and, where the project
  keeps one, a generated diagram (`docs/dev/<name>-schema.svg`, produced by a script in the
  same folder and derived from the Doctrine mapping). Only regenerate when a table in scope
  actually changed.
- The dev database and the test database are separate containers with separate credentials.

---

## 13. Adding a feature — the checklist

Adding a "create X" endpoint, end to end:

1. **DataModel** `Domain/DTO/DataModel/<Perimeter>/XDataModel.php` — public props, `DataModelInterface`,
   `createdAt`/`updatedAt`.
2. **Migration** — `make` a migration, apply it, regenerate the schema spec.
3. **Gateways** — `Domain/Gateway/Provider/<Perimeter>/XProviderGateway.php` (the query the use
   case needs, context-named) and/or `Domain/Gateway/Persister/<Perimeter>/XPersisterGateway.php`.
4. **Implementations** — `Infrastructure/Repository/<Perimeter>/XRepository.php` (joins +
   `addSelect` for every association read downstream) and
   `Infrastructure/Persister/<Perimeter>/XPersister.php`.
5. **DataInput** `Domain/DTO/Input/<Perimeter>/CreateXDataInput.php` — `final readonly`, `#[Assert\…]`,
   `SensitiveDataInputInterface` if it carries secrets.
6. **DataOutput** `Domain/DTO/Output/<Perimeter>/XDataOutput.php` — public properties, nothing else —
   **plus its mandatory** `Domain/Factory/OutputFactory/<Perimeter>/XOutputFactory.php`
   (`buildOne` / `buildMany`), which assigns every field by hand, dates through
   `Domain\DataTransformer\DateDataTransformer`.
7. **Constraints** for each rule beyond the DataInput's shape, static and pure.
8. **Validator** `Domain/Validation/Validator/<Perimeter>/CreateXValidator.php` — one per use case,
   always, input or not; calls its constraints one by one, accumulates, throws one
   `ValidationException` with an `ERROR_CODE`.
9. **UseCase** `UseCase/<Perimeter>/CreateXUseCase.php` — `final readonly`, single `execute`
   taking `UserDataModel $currentUser` first, its validator injected and handed the
   caller, load → validate → mutate → persist → `outputFactory->buildOne()`.
10. **Controller route** in `Infrastructure/Controller/<Perimeter>/XController.php` — extends
    `AbstractBaseController`, passes `$this->getCurrentUser()` first, `#[MapDataInput]`, use
    case injected as a method argument, full OpenAPI attributes.
11. **Unit test** for the validator (happy path + one per rule + accumulation) and for each
    constraint/factory.
12. **Integration test** for the use case, in its own `XUseCaseTest` (happy path asserting
    output *and* a gateway re-read, plus one method per error branch, conflicts set up in-test),
    **its query budget test**, and for a `List…` use case its growth test (§9.3). A write that
    raises an event asserts it there; a new handler gets its own `XEventHandlerTest` with its
    budget, and its line in `SynchronousEventDispatcherTest` (§9.3).
13. **Fixtures** — `Fixtures/<Perimeter>/XFixtures.php`, with `public const string`
    reference keys; the integration test lists the fixture classes it needs and reaches rows
    through `getReference()`, never through a hardcoded id.
14. `make pre-commit` — cs-fix, PHPStan level 8, unit suite. Then the integration suite.
15. **`docs/dev/api.md`** — the route's entry: URL, access tag, action and controller, summary,
    parameters, an example answer and its errors, consistent with the route's OpenAPI attributes
    and its use case's docblock.

---

## 14. Known inconsistencies in the source codebase, and the ruling adopted here

The codebase this blueprint is extracted from grew through a v0 → v1 migration and carries two
overlapping generations of several patterns. Each of these is called out so a new project starts
with **one** answer. Where the source disagrees with itself, the ruling below is what this document
teaches; revisit any of them if you prefer the other branch.

Rulings marked **✔** were arbitrated explicitly by the team. The others are this document's
defaults and remain open.

**Two deliberate divergences first.** These are not inconsistencies in the source codebase — they
are places where this blueprint knowingly does something else, because that is how new projects
should start:

- **Persisted classes are data models, not entities.** The source codebase puts them in
  `Domain/Entity/` with a bare noun (`Subscription`); this blueprint puts them in
  `Domain/DTO/DataModel/` with a `DataModel` suffix (`SubscriptionDataModel`), alongside
  `DataInput` and `DataOutput`. The word "entity" does not appear in a new project;
  `EntityNotFoundException` becomes `DataModelNotFoundException`.
- **Fixtures are plain PHP.** The source codebase uses `hautelook/alice-bundle` with YAML files
  under `../fixtures/Entity`; this blueprint uses `doctrine/doctrine-fixtures-bundle` with PHP
  fixture classes under `src/Fixtures/` (§10), which is also what lets tests
  stop depending on hardcoded ids (§9.4).

The table below lists only the places where the source codebase holds **two competing answers**. Plain
violations of a rule it already agreed on — Yoda comparisons, missing `final`, a deprecated
`Route` import, a validator carrying a `UseCase` infix — are not listed: §5 and §7 state the rule,
and a project started from this blueprint has nothing to migrate.

| # | Inconsistency observed | Ruling adopted in this blueprint |
| --- | --- | --- |
| 1 | Two repository stacks: `Domain/Repository/*` (Doctrine repositories inside Domain, some marked `@deprecated`, some not) and `Infrastructure/Repository/*` implementing gateways. Two classes even share a name. | **Infrastructure-only.** No repository in `Domain/`. Domain holds gateway interfaces exclusively. |
| 2 | `Domain/DataProvider/*` wrappers around the legacy repositories, all `@deprecated "should be replaced by a gateway"`, still used by 4 commands and 5 use cases. | **Drop the concept.** Gateways only. |
| 3 | Three persister base classes coexist: `AbstractBaseMysqlPersister` (the documented one), `AbstractPersister`, and `DoctrinePersister`/`PersisterInterface` (a generic `add/remove/commit` façade). | **`AbstractBaseMysqlPersister` only.** |
| 4 | Two outbound-integration generations: the documented `GiftCardProviderApiFinder` + `GiftCardProviderApiInterface` + YAML map (all `@deprecated`), and the tagged-locator `ProviderHttpClientInterface` + `…Resolver` (no YAML). The project's own `../CLAUDE.md` still documents the deprecated one. | **Tagged services + locator** (§6.15). |
| 5 | Output DTO suffix: most are `…DataOutput`, but `GiftCardOutput`, `MappingOutput`, `FixedFaceValueOutput`, `CustomFaceValueOutput`, `SimpleReportOutput` are `…Output`. | **✔ `…DataOutput` everywhere**, symmetric with `…DataInput` — nested value objects and generic envelopes included. |
| 6 | Entity→output mapping: some use cases call `$objectMapper->map(...)` directly, others go through an `OutputFactory` that also calls the mapper. | **✔ An `OutputFactory` always** (§6.9), even when trivial — and **✔ no object mapper for outputs**: the factory assigns every field by hand (§6.9, *No object mapper*). |
| 7 | Constraints: `NameAvailableConstraint` is static and pure; `ClientValidConstraint` is an injected service that queries a gateway and throws (marked `@deprecated "constraint should be static"`). | **Static, pure, violation-accumulating** (§6.8). |
| 8 | 9 of 19 entities have no `createdAt`/`updatedAt` despite the convention (`Provider`, `GiftCard`, `Client`, `Mapping`…). The abstract persister guards with `property_exists`. | **✔ Every entity declares both**, projections, caches and append-only logs included. Keep the `property_exists` guard as belt-and-braces. |
| 9 | `DataTransformer` exists in both `Domain/` and `Infrastructure/`, with two different date formats (`Y-m-d\TH:i:sP` vs `Y-m-d H:i:s`) — and a `Domain` output DTO imports the `Infrastructure` one, breaking domain purity. | **✔ Both, with disjoint roles** (§6.18): `Domain/DataTransformer` = pure formatters, the only ones a DataOutput may reference; `Infrastructure/DataTransformer` = vendor parsing/sanitising, never imported by Domain. **One API date format: ISO 8601 with offset** (`Y-m-d\TH:i:sP`), held in a single `const`. |
| 10 | Gateway coverage is partial: `GiftCardConfigPersister` and `ProviderMerchantRawDataPersister` implement no gateway and are injected as concrete classes; `GiftCardConfigPersisterGateway` does not exist. Persisters also live both flat and in a `Persister/GiftCard/` subfolder. | **✔ Every persister implements a gateway, without exception** — projections, caches and vendor raw data included, even when only Infrastructure writes to them. Persisters stay flat in `Infrastructure/Persister/`. |
| 11 | Exception placement: `ValidationException` in `Domain/Exception`, `EntityNotFoundException` and `DataInputMappingException` in `Infrastructure/Exception` — and use cases import the infrastructure ones. `EntityNotFoundException` is also constructed both with a class name and with a free-text message. | **✔ Keep the split** (domain rule vs infrastructure failure), documented as the one allowed UseCase→Infrastructure import, and **always construct `EntityNotFoundException` with `Entity::class`**. |
| 12 | `../Makefile` targets are `php-cs-fixer` / `phpstan` (which `.git-hooks/pre-commit` calls correctly), but `../../../CLAUDE.md` and the README both document `make cs-fix` / `make stan`, which do not exist. `reset_db` and `reset-db` both exist with different semantics (the latter runs `--env=dev` inside the *test* container). | **✔ kebab-case everywhere, one name per action, no aliases** (§3.1); the README, the agent-facing doc and the git hook cite only targets that exist, checked in CI. |
| 13 | `UseCase::execute` signatures vary: `execute(XDataInput)`, `execute(int $id, XDataInput)`, `execute(int $id)`, `execute(string $poolId)`, while `../CLAUDE.md` documents only the first. | **✔ All four are legitimate** and documented as such (§6.10): the DataInput carries the body, scalars carry route identity. |
| 14 | `Domain/GiftCard/GiftCardEligibility` is a domain service with no suffix, in a folder shaped unlike the rest of `Domain/`; `Domain/DataProvider/Merchant/ClientDataProvider` sits under a sub-domain folder that does not match its entity. | **✔ Domain services live in `Domain/<Perimeter>/` and stay unsuffixed** — their name says what they do; but the perimeter folder must be the one of the aggregate they serve. |

---

## 15. Anti-patterns

Rejected in review, every time:

- Injecting `EntityManagerInterface` or a `Repository` outside `Infrastructure/`.
- Calling Doctrine's `find` / `findBy` / `findOneBy` / `findAll` from application code.
- Relying on lazy loading instead of `addSelect`.
- A use case with a second public method.
- Business logic in a controller or in a command.
- A validator that fails fast instead of accumulating.
- A constraint that queries the database.
- `new \DateTimeImmutable()` instead of the clock (`Psr\Clock\ClockInterface`, `DayClockContractGateway`).
- Any method but the constructor on a DTO — data model, DataInput, DataOutput, event (§6.0); a
  constructor that does more than initialise.
- A use case without its own validator, or a use case calling a Constraint itself.
- A use case a controller calls without `UserDataModel $currentUser` first, or with an id
  of the caller beside it (`$ownerId`, `$actingUserId`); a validator not taking it first.
- `#[CurrentUser]`, `$this->getUser()` or `SecurityUser` in a controller route: the caller comes
  from `getCurrentUser()`.
- A data model with an id fetched by id **and** owner (`findOneByIdForOwner`): fetch it by id,
  and let `IsOwnerConstraint` refuse it in the validator.
- A child looked up through its parent's collections (`$workout->findSet($id)`): fetch it by id
  from its own provider gateway, and let its `…InWorkoutConstraint` check the parent.
- A gateway call in a loop, directly or through a method the loop calls (§6.2): one
  `findAllByIds`, a join, or a query taking the whole list.
- An integration test class covering several use cases, a use case tested outside its own
  `XUseCaseTest`, or a rule tested anywhere but in the use case that raises it (§9.3).
- A use case without its query budget test, a `List…` use case without its growth test, or a
  `max:` raised without the line saying why (§9.3).
- A use case test asserting what a handler wrote, a handler tested only through the use cases
  that reach it, or a handler without its own test class and budget (§9.3).
- A back-office validator whose first rule is not `IsAdminConstraint`.
- A use case returning early before its validator has run.
- A rule written inline in a validator instead of a Constraint class.
- An object mapper, or any reflection-based mapping (attributes, "same name" copy helpers, a
  serializer normalising a data model), to build a DataOutput (§6.9). DataInputs are not
  concerned: the resolver's serializer builds them (§6.12).
- A use case or a controller writing `new XDataOutput()` instead of asking its OutputFactory.
- Importing `Infrastructure\DataTransformer` from `Domain/`.
- A second date format anywhere in the API.
- A backed enum where a `Registry` belongs.
- A Makefile target that exists under two spellings, or a doc citing one that does not exist.
- `if ($x)` / `if ($x === true)` / `if (!$x)`.
- A `services.yaml` alias for a gateway (it means two implementations exist).
- A hand-maintained `match`/YAML map of interchangeable implementations instead of a tag.
- An integration test whose conflict setup lives in a fixture.
- A test that hardcodes a row id instead of going through a fixture reference.
- A YAML fixture file, or any fixture library beyond `doctrine/doctrine-fixtures-bundle`.
- The word "entity" for a persisted class — it is a **data model**, in `Domain/DTO/DataModel/`.
- A new pattern introduced next to an existing one without deprecating the old one.
- A new kind of component — suffix, folder, role — written without the project owner's explicit
  go-ahead (§5).
- A folder created directly under `Domain/`, `Infrastructure/` or `UseCase/` without the project
  owner's explicit go-ahead first (§4).
- A new kind of gateway, or a new `ContractGateway`, written without the project owner's explicit
  go-ahead first (§6.2, §6.19).
- A DataTransformer that changes a concept, or an Evaluator that only changes a format (§6.18,
  §6.20) — and either one chosen without asking the project owner, with the analysis.
- An outbound contract as a `…Interface` outside `Domain/Gateway/` — it is a `ContractGateway`
  (§6.19).
- A reaction to a write coded inside a persister or a use case instead of an event handler
  ([domain-events.md](domain-events.md)).
- A `Types::DECIMAL` or `Types::SMALLFLOAT` column, or a decimal left for the column to round
  (§6.1).
- A `cascade: ['remove']` or an `orphanRemoval` on a collection, or children deleted one by one
  before their parent: the child's foreign key carries `onDelete: 'CASCADE'` (§6.1).
