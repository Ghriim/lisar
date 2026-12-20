# API

Every route the back end serves, generated from the OpenAPI the controllers declare (Nelmio,
`/api/doc`), the router, and the docblock of the use case each route calls. Keep it in step with
them: a route added, changed or removed updates its entry here (backend-architecture §13).

**Who may call a route**, from `config/packages/security.yaml`:

| Tag | Means |
| --- | --- |
| 🌐 `public` | no token: signing up, and opening, renewing or dropping a session |
| 👤 `user` | a website access token (`ROLE_USER`) — `/api/me/…` is the signed-in person's own data, the rest of `/api/…` reference data read signed in |
| 🛡️ `admin` | a back-office access token (`ROLE_ADMIN`) — everything under `/api/admin/…` |

**Conventions shared by every route** (backend-architecture §6.11–§6.13):

- The access token travels as `Authorization: Bearer <token>`; the refresh token as an HttpOnly cookie.
- Bodies are JSON. A payload that breaks a rule answers `422` with `{"violations": {"<field>": ["<error_code>"]}}`;
  a row that is not the caller's answers `404` with `{"message": …}`, as if it did not exist. A refused sign-in answers
  `401` (`invalid_credentials`) or `403` (`account_deactivated`, `wrong_audience`). The full table is backend-architecture §6.13.
- Dates are ISO 8601 with offset (`2026-12-13T09:30:00+01:00`), days `YYYY-MM-DD`.
- Every successful write under `/api/me/` carries an `X-Experience` header: `{"level", "experience",
  "experienceIntoLevel", "experienceForNextLevel"}`, the global progress after it.

The response examples are built from the schemas, with plausible values: their shape is exact, their
values are illustrations.

## Contents

- [Arithmetic](#arithmetic) — 4 routes
- [Category](#category) — 8 routes
- [Gamification](#gamification) — 1 route
- [Habits](#habits) — 12 routes
- [Library](#library) — 19 routes
- [Planning](#planning) — 12 routes
- [Todo](#todo) — 16 routes
- [Tracking](#tracking) — 15 routes
- [Training](#training) — 76 routes
- [User](#user) — 14 routes

## Arithmetic

### `GET /api/me/arithmetic`

👤 `user` · **getArithmeticOverview** · `ArithmeticController` (`App\Infrastructure\Controller\Arithmetic\ArithmeticController`)

The screen of mental arithmetic for the caller: each level, open or not, and its record; what today has earned.

Use case: `GetArithmeticOverviewUseCase`.

**`200`** — The five levels, in order: open or not — level 1 always, the next once the one before had `unlockThreshold` right answers in one session —, the `record` there (the most right answers in one session, `null` never played) and what a right answer earns; the length of a session in seconds; what mental arithmetic earned today, and the day's ceiling.

```json
{
    "levels": [
        {
            "level": 1,
            "isUnlocked": true,
            "record": 18,
            "experiencePerRightAnswer": 2
        },
        {
            "level": 2,
            "isUnlocked": true,
            "record": 9,
            "experiencePerRightAnswer": 4
        },
        {
            "level": 3,
            "isUnlocked": false,
            "record": null,
            "experiencePerRightAnswer": 7
        }
    ],
    "unlockThreshold": 15,
    "sessionSeconds": 60,
    "experienceToday": 340,
    "experienceCeiling": 1000
}
```

Errors: none beyond the shared ones.

### `GET /api/me/arithmetic/sessions`

👤 `user` · **listArithmeticSessions** · `ArithmeticController` (`App\Infrastructure\Controller\Arithmetic\ArithmeticController`)

The history of mental arithmetic: the caller's sessions, the latest first, a page at a time, each with what it earned.

Use case: `ListArithmeticSessionsUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `page` | query | integer | no | default `1` |
| `perPage` | query | integer | no | default `25`, at most `100` |

**`200`** — The sessions, the latest started first, in the paginated envelope; `correction` and `question` are always `null` here.

```json
{
    "items": [
        {
            "id": 2,
            "level": 2,
            "startedAt": "2026-12-19T19:00:00+01:00",
            "endsAt": "2026-12-19T19:01:00+01:00",
            "rightAnswerCount": 9,
            "answerCount": 11,
            "experience": 36,
            "correction": null,
            "question": null
        }
    ],
    "total": 2,
    "page": 1,
    "perPage": 25
}
```

Errors: `422` Invalid page or perPage (`page_invalid`, `per_page_invalid`).

### `POST /api/me/arithmetic/sessions`

👤 `user` · **createArithmeticSession** · `ArithmeticController` (`App\Infrastructure\Controller\Arithmetic\ArithmeticController`)

Starting a session of mental arithmetic at a level open to the caller: its 60 seconds count from now, and its first calculation comes with it.

Use case: `CreateArithmeticSessionUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `level` | body | integer | yes | 1 to 5, open to the caller |

**`201`** — The session, started now, with its first calculation in `question` — its result kept back.

```json
{
    "id": 3,
    "level": 2,
    "startedAt": "2026-12-20T18:00:00+01:00",
    "endsAt": "2026-12-20T18:01:00+01:00",
    "rightAnswerCount": 0,
    "answerCount": 0,
    "experience": 0,
    "correction": null,
    "question": {
        "id": 42,
        "expression": "7 × 8",
        "answer": null,
        "givenAnswer": null,
        "isRight": null
    }
}
```

Errors: `422` No level (`level_required`), not one of the five (`level_invalid`), or not open yet (`level_locked`).

### `PUT /api/me/arithmetic/questions/{id}`

👤 `user` · **updateArithmeticQuestion** · `ArithmeticController` (`App\Infrastructure\Controller\Arithmetic\ArithmeticController`)

Answering a calculation of a session in progress: the server corrects it — right when it is the result, to the tenth — and draws the next. A right answer earns, by the level, to Esprit, within the day's ceiling; a wrong one costs the time it took.

Use case: `UpdateArithmeticQuestionUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `answer` | body | number | yes | 0 to 100 000; a decimal at level 5 — the website sends `3.5` for « 3,5 » |

**`200`** — The session as it stands: `correction`, the calculation just answered, with its result and the answer given; `question`, the next one.

```json
{
    "id": 3,
    "level": 2,
    "startedAt": "2026-12-20T18:00:00+01:00",
    "endsAt": "2026-12-20T18:01:00+01:00",
    "rightAnswerCount": 1,
    "answerCount": 1,
    "experience": 4,
    "correction": {
        "id": 42,
        "expression": "7 × 8",
        "answer": 56,
        "givenAnswer": 56,
        "isRight": true
    },
    "question": {
        "id": 43,
        "expression": "64 − 27",
        "answer": null,
        "givenAnswer": null,
        "isRight": null
    }
}
```

Errors: `404` No such calculation on this account. · `422` No answer (`answer_required`, `answer_invalid`), a calculation answered already (`question_already_answered`), or its session over (`session_over`).

## Category

### `GET /api/admin/categories`

🛡️ `admin` · **listReferenceCategories** · `AdminCategoryController` (`App\Infrastructure\Controller\Category\Admin\AdminCategoryController`)

The common categories, and only those: what people create for themselves is theirs, and the back-office never sees it.

Use case: `ListReferenceCategoriesUseCase`.

No parameter.

**`200`** — The common categories, alphabetically.

```json
[
    {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    }
]
```

### `POST /api/admin/categories`

🛡️ `admin` · **createReferenceCategory** · `AdminCategoryController` (`App\Infrastructure\Controller\Category\Admin\AdminCategoryController`)

The category, visible to everyone.

Use case: `CreateReferenceCategoryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `label` | body | string | yes | max length 32 |
| `icon` | body | string (`home` \| `run` \| `book` \| `dumbbell` \| `droplet` \| `leaf` \| `moon` \| `heart` \| `target` \| `guitar` \| `brush` \| `notebook` \| `monitor`) | yes |  |
| `stat` | body | string (`strength` \| `endurance` \| `agility` \| `intelligence` \| `spirit` \| `willpower`) | yes |  |

**`201`** — The category, visible to everyone.

```json
{
    "id": 1,
    "label": "Maison",
    "isPersonal": false,
    "icon": "home",
    "stat": "strength"
}
```

Errors: `422` Blank or already-used label.

### `PUT /api/admin/categories/{id}`

🛡️ `admin` · **updateReferenceCategory** · `AdminCategoryController` (`App\Infrastructure\Controller\Category\Admin\AdminCategoryController`)

The category, renamed for everyone.

Use case: `UpdateReferenceCategoryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `label` | body | string | yes | max length 32 |
| `icon` | body | string (`home` \| `run` \| `book` \| `dumbbell` \| `droplet` \| `leaf` \| `moon` \| `heart` \| `target` \| `guitar` \| `brush` \| `notebook` \| `monitor`) | yes |  |
| `stat` | body | string (`strength` \| `endurance` \| `agility` \| `intelligence` \| `spirit` \| `willpower`) | yes |  |

**`200`** — The category, renamed for everyone.

```json
{
    "id": 1,
    "label": "Maison",
    "isPersonal": false,
    "icon": "home",
    "stat": "strength"
}
```

Errors: `404` No such common category. · `422` Blank or already-used label.

### `DELETE /api/admin/categories/{id}`

🛡️ `admin` · **deleteReferenceCategory** · `AdminCategoryController` (`App\Infrastructure\Controller\Category\Admin\AdminCategoryController`)

Deleted.

Use case: `DeleteReferenceCategoryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such common category. · `422` Tasks still sit in it.

### `GET /api/me/categories`

👤 `user` · **listCategories** · `CategoryController` (`App\Infrastructure\Controller\Category\CategoryController`)

The categories a person may use: the reference ones, plus their own. Someone else's personal category never appears here.

Use case: `ListCategoriesUseCase`.

No parameter.

**`200`** — The reference categories plus the ones this account created.

```json
[
    {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    }
]
```

### `POST /api/me/categories`

👤 `user` · **createCategory** · `CategoryController` (`App\Infrastructure\Controller\Category\CategoryController`)

A category of this account's own.

Use case: `CreateCategoryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `label` | body | string | yes | max length 32 |
| `stat` | body | string (`strength` \| `endurance` \| `agility` \| `intelligence` \| `spirit` \| `willpower`) | yes |  |

**`201`** — A category of this account's own.

```json
{
    "id": 1,
    "label": "Maison",
    "isPersonal": false,
    "icon": "home",
    "stat": "strength"
}
```

Errors: `422` Blank or already-used label.

### `PUT /api/me/categories/{id}`

👤 `user` · **updateCategory** · `CategoryController` (`App\Infrastructure\Controller\Category\CategoryController`)

Renaming one's own category. A reference category comes back as not editable — the person can see it, so pretending it does not exist would only puzzle them.

Use case: `UpdateCategoryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `label` | body | string | yes | max length 32 |
| `stat` | body | string (`strength` \| `endurance` \| `agility` \| `intelligence` \| `spirit` \| `willpower`) | yes |  |

**`200`** — The category, renamed.

```json
{
    "id": 1,
    "label": "Maison",
    "isPersonal": false,
    "icon": "home",
    "stat": "strength"
}
```

Errors: `404` No such category for this account. · `422` A reference category, or a label already in use.

### `DELETE /api/me/categories/{id}`

👤 `user` · **deleteCategory** · `CategoryController` (`App\Infrastructure\Controller\Category\CategoryController`)

Deleted.

Use case: `DeleteCategoryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such category for this account. · `422` A reference category, or still in use.

## Gamification

### `GET /api/me/status`

👤 `user` · **getStatus** · `StatusController` (`App\Infrastructure\Controller\Gamification\StatusController`)

The caller's status: each stat's level, and the global level worked out on all their experience.

Use case: `GetStatusUseCase`.

No parameter.

**`200`** — The global level, then each stat by group, each with its level and how far it is from the next.

```json
{
    "progress": {
        "level": 3,
        "experience": 30,
        "experienceIntoLevel": 3,
        "experienceForNextLevel": 3
    },
    "groups": [
        {
            "group": "physical",
            "stats": [
                {
                    "stat": "endurance",
                    "progress": null
                }
            ]
        }
    ]
}
```

## Habits

### `GET /api/admin/habits`

🛡️ `admin` · **listHabits** · `AdminHabitController` (`App\Infrastructure\Controller\Habits\Admin\AdminHabitController`)

The whole catalogue for the back-office, active and retired alike, newest first.

Use case: `ListHabitsForAdminUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `isActive` | query | boolean | no |  |

**`200`** — The catalogue by name; the optional isActive filter narrows it to the offered or the retired.

```json
[
    {
        "id": 1,
        "name": "Lire",
        "sourceKind": "manual",
        "trackerKind": "steps",
        "trackerThreshold": 8000,
        "category": {
            "id": 1,
            "label": "Maison",
            "isPersonal": false,
            "icon": "home",
            "stat": "strength"
        },
        "isActive": false
    }
]
```

### `POST /api/admin/habits`

🛡️ `admin` · **createHabit** · `AdminHabitController` (`App\Infrastructure\Controller\Habits\Admin\AdminHabitController`)

Adding a habit to the catalogue, offered to everyone to subscribe to from now on.

Use case: `CreateHabitUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | yes | max length 128 |
| `sourceKind` | body | string (`manual` \| `tracker`) | yes |  |
| `trackerKind` | body | string | no | nullable |
| `trackerThreshold` | body | integer | no | nullable, min 1, max 1000000 |
| `categoryId` | body | integer | no | nullable, > 0 |

**`201`** — The habit, offered to everyone to subscribe to.

```json
{
    "id": 1,
    "name": "Lire",
    "sourceKind": "manual",
    "trackerKind": "steps",
    "trackerThreshold": 8000,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "isActive": false
}
```

Errors: `422` Invalid definition.

### `PUT /api/admin/habits/{id}`

🛡️ `admin` · **updateHabit** · `AdminHabitController` (`App\Infrastructure\Controller\Habits\Admin\AdminHabitController`)

Reconfiguring a catalogue habit. Changing a tracker's mark changes what the next days need; it does not rewrite the days already kept, whose outcome was frozen into their entry.

Use case: `UpdateHabitUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | yes | max length 128 |
| `sourceKind` | body | string (`manual` \| `tracker`) | yes |  |
| `trackerKind` | body | string | no | nullable |
| `trackerThreshold` | body | integer | no | nullable, min 1, max 1000000 |
| `categoryId` | body | integer | no | nullable, > 0 |

**`200`** — The habit. Days already kept do not change.

```json
{
    "id": 1,
    "name": "Lire",
    "sourceKind": "manual",
    "trackerKind": "steps",
    "trackerThreshold": 8000,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "isActive": false
}
```

Errors: `404` No such habit. · `422` Invalid definition.

### `POST /api/admin/habits/{id}/deactivate`

🛡️ `admin` · **deactivateHabit** · `AdminHabitController` (`App\Infrastructure\Controller\Habits\Admin\AdminHabitController`)

Retiring a habit from the catalogue. It stops being offered and stops counting, but the row stays — the days people kept it, and the experience they earned, outlive it.

Use case: `DeactivateHabitUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The habit, retired from the catalogue with its history kept.

```json
{
    "id": 1,
    "name": "Lire",
    "sourceKind": "manual",
    "trackerKind": "steps",
    "trackerThreshold": 8000,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "isActive": false
}
```

Errors: `404` No such habit.

### `POST /api/admin/habits/{id}/activate`

🛡️ `admin` · **activateHabit** · `AdminHabitController` (`App\Infrastructure\Controller\Habits\Admin\AdminHabitController`)

Putting a retired habit back in the catalogue, offered again with its history intact.

Use case: `ActivateHabitUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The habit, offered again.

```json
{
    "id": 1,
    "name": "Lire",
    "sourceKind": "manual",
    "trackerKind": "steps",
    "trackerThreshold": 8000,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "isActive": false
}
```

Errors: `404` No such habit.

### `GET /api/me/habits`

👤 `user` · **listHabits** · `HabitController` (`App\Infrastructure\Controller\Habits\HabitController`)

The person's kept habits, named only, to choose one from — the planning's form. It writes nothing.

Use case: `ListHabitsUseCase`.

No parameter.

**`200`** — The kept habits, named only, to choose one from.

```json
[
    {
        "habitId": 1,
        "name": "Lire",
        "category": {
            "id": 1,
            "label": "Maison",
            "isPersonal": false,
            "icon": "home",
            "stat": "strength"
        }
    }
]
```

### `GET /api/me/habits/today`

👤 `user` · **listTodayHabits** · `HabitController` (`App\Infrastructure\Controller\Habits\HabitController`)

The habits the day in progress asks for, as the dashboard lists them: the kept ones planned today, or with no planning at all, each with its last seven days. A habit its planning skips today is not in it. The ones still to do today come first, those kept after, each group by name. It writes nothing.

Use case: `ListTodayHabitsUseCase`.

No parameter.

**`200`** — The kept habits today asks for — planned today, or with no planning — each with its last seven days.

```json
[
    {
        "habitId": 1,
        "name": "Lire",
        "sourceKind": "manual",
        "category": {
            "id": 1,
            "label": "Maison",
            "isPersonal": false,
            "icon": "home",
            "stat": "strength"
        },
        "run": 7,
        "isCompletedToday": false,
        "days": [
            {
                "day": "2026-12-13",
                "isCompleted": false,
                "isPlanned": false
            }
        ]
    }
]
```

### `GET /api/me/habits/subscriptions`

👤 `user` · **listHabitSubscriptions** · `HabitController` (`App\Infrastructure\Controller\Habits\HabitController`)

The catalogue: every active habit, each flagged with whether it is kept, and a kept one with the schedules of its planning entries and its line — its last seven days, its run, today. It writes nothing.

Use case: `ListHabitSubscriptionsUseCase`.

No parameter.

**`200`** — The catalogue, each habit with the stat it feeds, flagged as kept or not, a kept one with its schedules and its line (its week, its run, today).

```json
[
    {
        "habitId": 1,
        "name": "Lire",
        "sourceKind": "manual",
        "trackerKind": "steps",
        "trackerThreshold": 8000,
        "category": {
            "id": 1,
            "label": "Maison",
            "isPersonal": false,
            "icon": "home",
            "stat": "strength"
        },
        "stat": "endurance",
        "isSubscribed": false,
        "schedules": [
            {
                "rule": "once",
                "startDate": "2026-12-13",
                "endDate": "2026-12-13",
                "weekdays": [
                    1
                ],
                "weekInterval": 1,
                "monthWeeks": [
                    1
                ],
                "monthDays": [
                    1
                ],
                "startTime": "07:30",
                "durationInMinutes": 45
            }
        ],
        "kept": {
            "habitId": 1,
            "name": "Lire",
            "sourceKind": "manual",
            "category": {
                "id": 1,
                "label": "Maison",
                "isPersonal": false,
                "icon": "home",
                "stat": "strength"
            },
            "run": 7,
            "isCompletedToday": false,
            "days": [
                {
                    "day": "2026-12-13",
                    "isCompleted": false,
                    "isPlanned": false
                }
            ]
        }
    }
]
```

### `POST /api/me/habits/{id}/complete`

👤 `user` · **completeHabit** · `HabitController` (`App\Infrastructure\Controller\Habits\HabitController`)

Ticking a manual habit for the day in progress. Idempotent: the count of a day is either kept or not, so ticking twice keeps it once — the moment it was first kept is not moved by a second tap. A tracker habit is not the person's to tick: it is kept by its tracker, and asking to tick one is refused.

Use case: `CompleteHabitUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The habit, kept for today, with its refreshed week.

```json
{
    "habitId": 1,
    "name": "Lire",
    "sourceKind": "manual",
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "run": 7,
    "isCompletedToday": false,
    "days": [
        {
            "day": "2026-12-13",
            "isCompleted": false,
            "isPlanned": false
        }
    ]
}
```

Errors: `404` No such habit, or not subscribed to it. · `422` A tracker habit is not ticked by hand.

### `DELETE /api/me/habits/{id}/complete`

👤 `user` · **uncompleteHabit** · `HabitController` (`App\Infrastructure\Controller\Habits\HabitController`)

Un-ticking a manual habit for the day in progress — the undo of CompleteHabitUseCase, for the mis-tap. Idempotent: a day that was not kept stays not kept. Only the day in progress, only a manual habit: a tracker habit is un-kept by its tracker, not by hand.

Use case: `UncompleteHabitUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The habit, un-kept for today (the undo of a mis-tap), with its refreshed week.

```json
{
    "habitId": 1,
    "name": "Lire",
    "sourceKind": "manual",
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "run": 7,
    "isCompletedToday": false,
    "days": [
        {
            "day": "2026-12-13",
            "isCompleted": false,
            "isPlanned": false
        }
    ]
}
```

Errors: `404` No such habit, or not subscribed to it. · `422` A tracker habit is not un-ticked by hand.

### `POST /api/me/habits/subscriptions/{id}`

👤 `user` · **subscribe** · `HabitController` (`App\Infrastructure\Controller\Habits\HabitController`)

Taking a habit on. Resuming a dropped one reactivates the same subscription rather than making a second — so its past is kept, not started over.

Use case: `SubscribeHabitUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The catalogue habit, now kept.

```json
{
    "habitId": 1,
    "name": "Lire",
    "sourceKind": "manual",
    "trackerKind": "steps",
    "trackerThreshold": 8000,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "stat": "endurance",
    "isSubscribed": false,
    "schedules": [
        {
            "rule": "once",
            "startDate": "2026-12-13",
            "endDate": "2026-12-13",
            "weekdays": [
                1
            ],
            "weekInterval": 1,
            "monthWeeks": [
                1
            ],
            "monthDays": [
                1
            ],
            "startTime": "07:30",
            "durationInMinutes": 45
        }
    ],
    "kept": {
        "habitId": 1,
        "name": "Lire",
        "sourceKind": "manual",
        "category": {
            "id": 1,
            "label": "Maison",
            "isPersonal": false,
            "icon": "home",
            "stat": "strength"
        },
        "run": 7,
        "isCompletedToday": false,
        "days": [
            {
                "day": "2026-12-13",
                "isCompleted": false,
                "isPlanned": false
            }
        ]
    }
}
```

Errors: `404` No such habit.

### `DELETE /api/me/habits/subscriptions/{id}`

👤 `user` · **unsubscribe** · `HabitController` (`App\Infrastructure\Controller\Habits\HabitController`)

Dropping a habit. The subscription is deactivated, not deleted: the days already kept stay, so resuming later picks the run back up rather than starting it over.

Use case: `UnsubscribeHabitUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The catalogue habit, no longer kept.

```json
{
    "habitId": 1,
    "name": "Lire",
    "sourceKind": "manual",
    "trackerKind": "steps",
    "trackerThreshold": 8000,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "stat": "endurance",
    "isSubscribed": false,
    "schedules": [
        {
            "rule": "once",
            "startDate": "2026-12-13",
            "endDate": "2026-12-13",
            "weekdays": [
                1
            ],
            "weekInterval": 1,
            "monthWeeks": [
                1
            ],
            "monthDays": [
                1
            ],
            "startTime": "07:30",
            "durationInMinutes": 45
        }
    ],
    "kept": {
        "habitId": 1,
        "name": "Lire",
        "sourceKind": "manual",
        "category": {
            "id": 1,
            "label": "Maison",
            "isPersonal": false,
            "icon": "home",
            "stat": "strength"
        },
        "run": 7,
        "isCompletedToday": false,
        "days": [
            {
                "day": "2026-12-13",
                "isCompleted": false,
                "isPlanned": false
            }
        ]
    }
}
```

Errors: `404` No such habit, or not subscribed to it.

## Library

### `GET /api/library/books`

👤 `user` · **listBooks** · `BookController` (`App\Infrastructure\Controller\Library\BookController`)

Searching the common book catalogue, by title, author, narrator, ISBN or ASIN, to add a book to one's library. Paginated: the catalogue will grow with the third-party book API.

Use case: `ListBooksUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `search` | query | string | no | Matched against the title, every author's and narrator's name, and every edition's ISBN and ASIN. |
| `page` | query | integer | no | default `1` |
| `perPage` | query | integer | no | default `25`, at most `100` |

**`200`** — The matching books, by title, each with its `summary` — as the book APIs give it, `null` with none —, its authors in the cover's order, its community rating — `ratingAverage`, its readers' average from 1 to 10 to one decimal, `null` with none, and `ratingCount`, how many rated it —, its primary genre — what it will earn by — and its secondary genres by name, its series and volume number, and its editions — print, in pages, or audio, in minutes with its narrators and, when known, its theoretical `pageCount`, what it earns by and not to be shown; each in its publisher's collection, at its number, if any —, in the paginated envelope.

```json
{
    "items": [
        {
            "id": 7,
            "title": "De bons présages",
            "summary": "L'Apocalypse est prévue pour samedi. …",
            "authors": [
                { "id": 7, "name": "Terry Pratchett" },
                { "id": 8, "name": "Neil Gaiman" }
            ],
            "primaryGenre": { "id": 10, "name": "Fantasy" },
            "secondaryGenres": [{ "id": 11, "name": "Humour" }],
            "series": null,
            "seriesNumber": null,
            "ratingAverage": null,
            "ratingCount": 0,
            "editions": [
                {
                    "id": 9,
                    "format": "print",
                    "publisher": { "id": 6, "name": "J'ai lu" },
                    "collection": null,
                    "collectionNumber": null,
                    "isbn": "9782290315101",
                    "asin": null,
                    "pageCount": 416,
                    "durationMinutes": null,
                    "narrators": [],
                    "coverUrl": null
                },
                {
                    "id": 11,
                    "format": "audio",
                    "publisher": { "id": 7, "name": "Audiolib" },
                    "collection": null,
                    "collectionNumber": null,
                    "isbn": null,
                    "asin": "B0LISAR002",
                    "pageCount": 416,
                    "durationMinutes": 750,
                    "narrators": [
                        { "id": 2, "name": "Inès Ondes" },
                        { "id": 3, "name": "Marc Timbre" }
                    ],
                    "coverUrl": null
                }
            ]
        }
    ],
    "total": 1,
    "page": 1,
    "perPage": 25
}
```

Errors: `422` Invalid search or pagination.

### `GET /api/me/books`

👤 `user` · **listUserBooks** · `UserBookController` (`App\Infrastructure\Controller\Library\UserBookController`)

The person's whole library in one call, each book with all its readings and its shelves — its five tabs and its shelf filter are drawn from it, so switching either asks the server nothing. Not paginated: one person's library stays in the hundreds at most.

Use case: `ListUserBooksUseCase`.

**`200`** — Every book of the library: by the reading it is shown by — its open one, or else its latest — the latest ended, started or added first. Its readings come the latest first.

```json
[
    {
        "id": 3,
        "book": {
            "id": 3,
            "title": "L'Étranger",
            "summary": "Meursault apprend la mort de sa mère sans verser une larme, …",
            "authors": [{ "id": 3, "name": "Albert Camus" }],
            "primaryGenre": { "id": 5, "name": "Roman" },
            "secondaryGenres": [{ "id": 6, "name": "Philosophie" }],
            "series": null,
            "seriesNumber": null,
            "ratingAverage": 7.5,
            "ratingCount": 2,
            "editions": [
                { "id": 4, "format": "print", "publisher": { "id": 4, "name": "Gallimard" }, "collection": { "id": 1, "name": "Folio" }, "collectionNumber": 2, "isbn": "9782070360024", "asin": null, "pageCount": 186, "durationMinutes": null, "narrators": [], "coverUrl": null },
                { "id": 5, "format": "print", "publisher": { "id": 4, "name": "Gallimard" }, "collection": null, "collectionNumber": null, "isbn": "9782070211500", "asin": null, "pageCount": 160, "durationMinutes": null, "narrators": [], "coverUrl": null }
            ]
        },
        "rating": 9,
        "review": "Sec, lumineux, et cette dernière page.",
        "shelves": [{ "id": 1, "name": "Classiques" }, { "id": 2, "name": "Vacances 2027" }],
        "readings": [
            {
                "id": 4,
                "editionId": 4,
                "status": "read",
                "currentPosition": 186,
                "stoppedAtPosition": null,
                "startedAt": "2026-10-01T20:00:00+00:00",
                "endedAt": "2026-10-05T22:30:00+00:00",
                "experience": 1960,
                "createdAt": "2026-12-19T17:00:00+00:00",
                "updatedAt": "2026-12-19T17:00:00+00:00"
            }
        ],
        "createdAt": "2026-12-19T17:00:00+00:00",
        "updatedAt": "2026-12-19T17:00:00+00:00"
    }
]
```

A library book has no edition of its own: each reading names its own, `editionId`, one of `book.editions` — changed at will while open (`PUT /api/me/readings/{id}/edition`), the one it was read in once ended. Its `currentPosition` and `stoppedAtPosition` are in that edition's unit — a page, or a minute in audio. Its `experience` is what it earned, ended, and what finishing it would earn, open. Its `status` is `wishlist` (« Envie »: wanted, not had yet), `to_read`, `reading`, `read` or `abandoned`. `shelves` are the person's own, by name.

Errors: none beyond the shared ones.

### `POST /api/me/books`

👤 `user` · **createUserBook** · `UserBookController` (`App\Infrastructure\Controller\Library\UserBookController`)

Adding a book of the catalogue to one's library, with its first reading « Envie », « À lire » or « En cours », in the edition chosen — or, wanted, the one aimed at. A book already in it is refused: it is read again from its page.

Use case: `CreateUserBookUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `bookId` | body | integer | yes | > 0 |
| `editionId` | body | integer | yes | > 0, one of the book's editions |
| `status` | body | string (`wishlist` \| `to_read` \| `reading`) | yes |  |

**`201`** — The library book, as `GET /api/me/books` lists them, with its one reading.

Errors: `422` Invalid payload, unknown book (`book_unknown`), an edition not of it (`edition_unknown`), or the book already in the library (`book_already_in_library`).

### `PUT /api/me/books/{id}`

👤 `user` · **updateUserBook** · `UserBookController` (`App\Infrastructure\Controller\Library\UserBookController`)

What the person says of a book of their library, sent as a whole: the rating, the review. Neither earns anything. The edition is each reading's own: `PUT /api/me/readings/{id}/edition`. The rating moves the book's community rating, `book.ratingAverage` and `book.ratingCount`, worked out again in the same request.

Use case: `UpdateUserBookUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `rating` | body | integer \| null | no | 1 to 10; null leaves it blank |
| `review` | body | string \| null | no | at most 20 000 characters; null or blank leaves it blank |

**`200`** — The library book, as `GET /api/me/books` lists them.

Errors: `404` No such library book on this account. · `422` Invalid payload (`rating_invalid`, `review_too_long`).

### `DELETE /api/me/books/{id}`

👤 `user` · **deleteUserBook** · `UserBookController` (`App\Infrastructure\Controller\Library\UserBookController`)

Taking a book out of one's library: its readings, its rating and its review go with it, and what the readings earned is taken back — the database deletes their gains with them. Its rating leaves the book's community rating, and it comes off its shelves, which stay.

Use case: `DeleteUserBookUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Out of the library, with its readings — what they earned taken back — and off its shelves.

No body.

Errors: `404` No such library book on this account.

### `PUT /api/me/books/{id}/shelves`

👤 `user` · **updateUserBookShelves** · `UserBookController` (`App\Infrastructure\Controller\Library\UserBookController`)

Putting a book of one's library on one's shelves, as a whole: on those sent, off the others; an empty list takes it off every one. It moves nothing earned, and no rating.

Use case: `UpdateUserBookShelvesUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes | the library book |
| `shelfIds` | body | integer[] | no | the person's shelves; a repeated id counts once. Empty by default |

**`200`** — The library book, as `GET /api/me/books` lists them, its `shelves` by name.

Errors: `404` No such library book. · `422` Another account's library book (`not_allowed`), an id that is no integer (`shelf_invalid`), or a shelf unknown or someone else's (`shelf_unknown`).

### `POST /api/me/books/{id}/readings`

👤 `user` · **createReading** · `UserBookController` (`App\Infrastructure\Controller\Library\UserBookController`)

Reading a book of one's library again, once its readings have ended: a new reading « En cours », started that instant, which earns again. No body: nothing is chosen. The earlier ones stay as they were.

Use case: `CreateReadingUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes | the library book |

**`201`** — The library book, as `GET /api/me/books` lists them, the new reading first.

Errors: `404` No such library book on this account. · `422` A reading of the book still open (`reading_still_open`).

### `DELETE /api/me/readings/{id}`

👤 `user` · **deleteReading** · `ReadingController` (`App\Infrastructure\Controller\Library\ReadingController`)

Deleting a reading, whatever its status, but not a book's last: that one goes with the book (`DELETE /api/me/books/{id}`). It takes back what it earned — the database deletes its gains with it — since a reading can be reopened at any time: kept, deleting then reading the book again would earn it twice.

Use case: `DeleteReadingUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted, and what it earned taken back.

No body.

Errors: `404` No such reading on this account. · `422` The book's last reading (`last_reading`).

### `PUT /api/me/readings/{id}/edition`

👤 `user` · **updateReadingEdition** · `ReadingController` (`App\Infrastructure\Controller\Library\ReadingController`)

Changing the edition an open reading is read in — « Envie », « À lire » or « En cours ». Its position stays from one edition to another of the same format; across formats it is unsaid again, minutes not being pages. An ended reading keeps the edition it was read in: nothing earned moves.

Use case: `UpdateReadingEditionUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `editionId` | body | integer | yes | > 0, one of the book's editions |

**`200`** — The library book the reading is of, as `GET /api/me/books` lists them.

Errors: `404` No such reading on this account. · `422` Invalid payload (`edition_required`, `edition_invalid`), a reading ended (`reading_status_invalid`), an edition not of the book (`edition_unknown`), or one of the same format ending before the reading's position (`edition_too_short`).

### `PUT /api/me/readings/{id}/position`

👤 `user` · **updateReadingPosition** · `ReadingController` (`App\Infrastructure\Controller\Library\ReadingController`)

Moving where a reading « En cours » is: a page, or a minute heard in audio. It earns nothing: a reading earns when it ends.

Use case: `UpdateReadingPositionUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `currentPosition` | body | integer | yes | ≥ 0, at most the end of its edition: its last page, or its duration in minutes |

**`200`** — The library book the reading is of, as `GET /api/me/books` lists them.

Errors: `404` No such reading on this account. · `422` Not « En cours » (`reading_status_invalid`), or a position beyond the end of its edition (`current_position_beyond_edition`).

### `POST /api/me/readings/{id}/acquire`

👤 `user` · **acquireReading** · `ReadingController` (`App\Infrastructure\Controller\Library\ReadingController`)

The book wanted is had: its reading « Envie » goes « À lire ». Nothing is started, nothing earned. One « À lire » already is left as it is.

Use case: `AcquireReadingUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The library book the reading is of, as `GET /api/me/books` lists them.

Errors: `404` No such reading on this account. · `422` Started or ended: neither « Envie » nor « À lire » (`reading_status_invalid`).

### `POST /api/me/readings/{id}/start`

👤 `user` · **startReading** · `ReadingController` (`App\Infrastructure\Controller\Library\ReadingController`)

Starting a reading « Envie » or « À lire »: « En cours » from that instant — a book wanted is had, then. One already started is left as it is.

Use case: `StartReadingUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The library book the reading is of, as `GET /api/me/books` lists them.

Errors: `404` No such reading on this account. · `422` Ended: reopened, not started (`reading_status_invalid`).

### `POST /api/me/readings/{id}/finish`

👤 `user` · **finishReading** · `ReadingController` (`App\Infrastructure\Controller\Library\ReadingController`)

Finishing a reading, « À lire » or « En cours »: « Lu » from that instant, at the end of its edition. It earns then — its pages to Intelligence, or in audio 80 % of the edition's theoretical pages (4 per minute with none), and 100 to Volonté. One already read is left as it is.

Use case: `FinishReadingUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The library book the reading is of, as `GET /api/me/books` lists them: the reading earned.

Errors: `404` No such reading on this account. · `422` « Abandonné »: reopened first; « Envie »: had first (`reading_status_invalid`).

### `POST /api/me/readings/{id}/abandon`

👤 `user` · **abandonReading** · `ReadingController` (`App\Infrastructure\Controller\Library\ReadingController`)

Giving a reading up at a page — a minute in audio —, or correcting where an abandoned one stopped. It earns the pages up to there — in audio, its whole in proportion to the time heard —, to Intelligence, and no bonus.

Use case: `AbandonReadingUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `stoppedAtPosition` | body | integer | yes | ≥ 1, before the end of its edition |

**`200`** — The library book the reading is of, as `GET /api/me/books` lists them: the reading earned.

Errors: `404` No such reading on this account. · `422` « Lu »: reopened first; « Envie »: had first (`reading_status_invalid`); or a stopping point not before the end of its edition (`stopped_at_position_beyond_edition`).

### `POST /api/me/readings/{id}/reopen`

👤 `user` · **reopenReading** · `ReadingController` (`App\Infrastructure\Controller\Library\ReadingController`)

Reopening a reading « Lu » or « Abandonné », at any time: « En cours » again, in the edition it was read in, back where it stopped, and what it earned goes back. One still open is left as it is.

Use case: `ReopenReadingUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The library book the reading is of, as `GET /api/me/books` lists them.

Errors: `404` No such reading on this account. · `422` Another reading of the book is open (`reading_still_open`).

### `GET /api/me/shelves`

👤 `user` · **listShelves** · `ShelfController` (`App\Infrastructure\Controller\Library\ShelfController`)

The person's shelves, by name — the empty ones too, which the library's books alone would not show. How many books each holds is counted from `GET /api/me/books`.

Use case: `ListShelvesUseCase`.

**`200`** — The account's shelves, by name.

```json
[
    { "id": 1, "name": "Classiques" },
    { "id": 3, "name": "Prêtés" },
    { "id": 2, "name": "Vacances 2027" }
]
```

Errors: none beyond the shared ones.

### `POST /api/me/shelves`

👤 `user` · **createShelf** · `ShelfController` (`App\Infrastructure\Controller\Library\ShelfController`)

A shelf of the person's own, empty, under a name none of their shelves has — the case aside. Books are put on it with `PUT /api/me/books/{id}/shelves`.

Use case: `CreateShelfUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | yes | trimmed; not blank, at most 50 characters |

**`201`** — The shelf, `{ "id": 4, "name": "À offrir" }`.

Errors: `422` A blank name (`name_required`), one too long (`name_too_long`), or one of the account's shelves' already (`shelf_name_already_used`).

### `PUT /api/me/shelves/{id}`

👤 `user` · **updateShelf** · `ShelfController` (`App\Infrastructure\Controller\Library\ShelfController`)

Renaming one of the person's shelves: its books stay on it.

Use case: `UpdateShelfUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | yes | trimmed; not blank, at most 50 characters; it may stay the same |

**`200`** — The shelf, renamed.

Errors: `404` No such shelf. · `422` Another account's shelf (`not_allowed`), a blank or too long name (`name_required`, `name_too_long`), or another of the account's shelves' (`shelf_name_already_used`).

### `DELETE /api/me/shelves/{id}`

👤 `user` · **deleteShelf** · `ShelfController` (`App\Infrastructure\Controller\Library\ShelfController`)

Deleting one of the person's shelves: its books come off it, and stay in the library.

Use case: `DeleteShelfUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such shelf. · `422` Another account's shelf (`not_allowed`).

## Planning

### `GET /api/me/planning/habits`

👤 `user` · **listHabitPlanningEntries** · `HabitPlanningController` (`App\Infrastructure\Controller\Planning\HabitPlanningController`)

The caller's habit planning over some days: their entries, the dates those give, each kept, missed or to come, and the days a planned habit was kept unplanned. A habit without any entry counts every day, and is not on the planning.

Use case: `ListHabitPlanningEntriesUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `from` | query | string | yes | The first day, "YYYY-MM-DD". |
| `to` | query | string | yes | The last day, included; six weeks at most from the first. |

**`200`** — Every entry of the account, the dates they give over those days, each kept, missed or to come, and the days a planned habit was kept unplanned.

```json
{
    "entries": [
        {
            "id": 1,
            "habitId": 1,
            "habitName": "Lire",
            "habitIcon": "home",
            "habitCategory": {
                "id": 1,
                "label": "Maison",
                "isPersonal": false,
                "icon": "home",
                "stat": "strength"
            },
            "habitSourceKind": "manual",
            "schedule": {
                "rule": "once",
                "startDate": "2026-12-13",
                "endDate": "2026-12-13",
                "weekdays": [
                    1
                ],
                "weekInterval": 1,
                "monthWeeks": [
                    1
                ],
                "monthDays": [
                    1
                ],
                "startTime": "07:30",
                "durationInMinutes": 45
            }
        }
    ],
    "slots": [
        {
            "entryId": 1,
            "habitId": 1,
            "day": "2026-12-13",
            "state": "endurance"
        }
    ]
}
```

Errors: `422` Days missing, malformed, or too far apart.

### `POST /api/me/planning/habits`

👤 `user` · **createHabitPlanningEntry** · `HabitPlanningController` (`App\Infrastructure\Controller\Planning\HabitPlanningController`)

Some days of a habit the caller keeps planned on a rule of dates. Its first entry turns the habit from every day to the days its entries ask for.

Use case: `CreateHabitPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `habitId` | body | integer | no | > 0, default `0` |
| `schedule` | body | PlanningScheduleDataInput | no |  |
| `schedule.rule` | body | string (`once` \| `weekly` \| `monthly_weekday` \| `monthly_day`) | no | default `""` |
| `schedule.startDate` | body | string | no | default `""` |
| `schedule.endDate` | body | string | no | nullable |
| `schedule.weekdays` | body | list<integer> | no |  |
| `schedule.weekInterval` | body | integer | no | min 1, max 52, default `1` |
| `schedule.monthWeeks` | body | list<integer> | no |  |
| `schedule.monthDays` | body | list<integer> | no |  |
| `schedule.startTime` | body | string | no | nullable |
| `schedule.durationInMinutes` | body | integer | no | nullable, min 1, max 1440 |

**`201`** — Planned.

```json
{
    "id": 1,
    "habitId": 1,
    "habitName": "Lire",
    "habitIcon": "home",
    "habitCategory": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "habitSourceKind": "manual",
    "schedule": {
        "rule": "once",
        "startDate": "2026-12-13",
        "endDate": "2026-12-13",
        "weekdays": [
            1
        ],
        "weekInterval": 1,
        "monthWeeks": [
            1
        ],
        "monthDays": [
            1
        ],
        "startTime": "07:30",
        "durationInMinutes": 45
    }
}
```

Errors: `422` No such habit kept on this account, or a schedule that does not hold.

### `PUT /api/me/planning/habits/{id}`

👤 `user` · **updateHabitPlanningEntry** · `HabitPlanningController` (`App\Infrastructure\Controller\Planning\HabitPlanningController`)

A habit entry replaced whole. Nothing of the past is stored, so nothing of it moves: a day kept stays kept — it is the habit's own — and the dates to come follow the new rule.

Use case: `UpdateHabitPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `habitId` | body | integer | no | > 0, default `0` |
| `schedule` | body | PlanningScheduleDataInput | no |  |
| `schedule.rule` | body | string (`once` \| `weekly` \| `monthly_weekday` \| `monthly_day`) | no | default `""` |
| `schedule.startDate` | body | string | no | default `""` |
| `schedule.endDate` | body | string | no | nullable |
| `schedule.weekdays` | body | list<integer> | no |  |
| `schedule.weekInterval` | body | integer | no | min 1, max 52, default `1` |
| `schedule.monthWeeks` | body | list<integer> | no |  |
| `schedule.monthDays` | body | list<integer> | no |  |
| `schedule.startTime` | body | string | no | nullable |
| `schedule.durationInMinutes` | body | integer | no | nullable, min 1, max 1440 |

**`200`** — Replaced whole: the dates to come follow it.

```json
{
    "id": 1,
    "habitId": 1,
    "habitName": "Lire",
    "habitIcon": "home",
    "habitCategory": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "habitSourceKind": "manual",
    "schedule": {
        "rule": "once",
        "startDate": "2026-12-13",
        "endDate": "2026-12-13",
        "weekdays": [
            1
        ],
        "weekInterval": 1,
        "monthWeeks": [
            1
        ],
        "monthDays": [
            1
        ],
        "startTime": "07:30",
        "durationInMinutes": 45
    }
}
```

Errors: `404` No such entry on this account. · `422` No such habit kept on this account, or a schedule that does not hold.

### `DELETE /api/me/planning/habits/{id}`

👤 `user` · **deleteHabitPlanningEntry** · `HabitPlanningController` (`App\Infrastructure\Controller\Planning\HabitPlanningController`)

A habit entry gone, its dates to come with it. The days the habit was kept stay. Its last entry cannot go: a kept habit always has a planning.

Use case: `DeleteHabitPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted; the days the habit was kept stay.

No body.

Errors: `404` No such entry on this account.

### `GET /api/me/planning/tasks`

👤 `user` · **listTaskPlanningEntries** · `TaskPlanningController` (`App\Infrastructure\Controller\Planning\TaskPlanningController`)

The caller's task planning over some days: their entries, and the dates those give — open or done once their task is made, to come before.

Use case: `ListTaskPlanningEntriesUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `from` | query | string | yes | The first day, "YYYY-MM-DD". |
| `to` | query | string | yes | The last day, included; six weeks at most from the first. |

**`200`** — Every entry of the account, and the dates they give over those days, each open, done or to come.

```json
{
    "entries": [
        {
            "id": 1,
            "title": "Buy a birthday present",
            "description": "Something she would not buy herself.",
            "category": {
                "id": 1,
                "label": "Maison",
                "isPersonal": false,
                "icon": "home",
                "stat": "strength"
            },
            "todoId": 1,
            "schedule": {
                "rule": "once",
                "startDate": "2026-12-13",
                "endDate": "2026-12-13",
                "weekdays": [
                    1
                ],
                "weekInterval": 1,
                "monthWeeks": [
                    1
                ],
                "monthDays": [
                    1
                ],
                "startTime": "07:30",
                "durationInMinutes": 45
            }
        }
    ],
    "slots": [
        {
            "entryId": 1,
            "taskId": 1,
            "day": "2026-12-13",
            "state": "endurance"
        }
    ]
}
```

Errors: `422` Days missing, malformed, or too far apart.

### `POST /api/me/planning/tasks`

👤 `user` · **createTaskPlanningEntry** · `TaskPlanningController` (`App\Infrastructure\Controller\Planning\TaskPlanningController`)

A task model planned on a rule of dates. A single date's task is made at once, and today's if a recurring rule falls today: the persister says the entry was created, and its handler makes them.

Use case: `CreateTaskPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `title` | body | string | no | max length 255, default `""` |
| `description` | body | string | no | nullable, max length 10000 |
| `categoryId` | body | integer | no | nullable, > 0 |
| `schedule` | body | PlanningScheduleDataInput | no |  |
| `schedule.rule` | body | string (`once` \| `weekly` \| `monthly_weekday` \| `monthly_day`) | no | default `""` |
| `schedule.startDate` | body | string | no | default `""` |
| `schedule.endDate` | body | string | no | nullable |
| `schedule.weekdays` | body | list<integer> | no |  |
| `schedule.weekInterval` | body | integer | no | min 1, max 52, default `1` |
| `schedule.monthWeeks` | body | list<integer> | no |  |
| `schedule.monthDays` | body | list<integer> | no |  |
| `schedule.startTime` | body | string | no | nullable |
| `schedule.durationInMinutes` | body | integer | no | nullable, min 1, max 1440 |
| `todoId` | body | integer | no | nullable, > 0 |

**`201`** — Planned; a single date's task, or today's, is made at once.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "todoId": 1,
    "schedule": {
        "rule": "once",
        "startDate": "2026-12-13",
        "endDate": "2026-12-13",
        "weekdays": [
            1
        ],
        "weekInterval": 1,
        "monthWeeks": [
            1
        ],
        "monthDays": [
            1
        ],
        "startTime": "07:30",
        "durationInMinutes": 45
    }
}
```

Errors: `422` A model or a schedule that does not hold, or no such category for this account.

### `PUT /api/me/planning/tasks/{id}`

👤 `user` · **updateTaskPlanningEntry** · `TaskPlanningController` (`App\Infrastructure\Controller\Planning\TaskPlanningController`)

A task entry replaced whole. What already fell stays as it was — today's task and those before, done or not; the dates to come follow the new model and rule (SyncPlannedTasksEventHandler).

Use case: `UpdateTaskPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `title` | body | string | no | max length 255, default `""` |
| `description` | body | string | no | nullable, max length 10000 |
| `categoryId` | body | integer | no | nullable, > 0 |
| `schedule` | body | PlanningScheduleDataInput | no |  |
| `schedule.rule` | body | string (`once` \| `weekly` \| `monthly_weekday` \| `monthly_day`) | no | default `""` |
| `schedule.startDate` | body | string | no | default `""` |
| `schedule.endDate` | body | string | no | nullable |
| `schedule.weekdays` | body | list<integer> | no |  |
| `schedule.weekInterval` | body | integer | no | min 1, max 52, default `1` |
| `schedule.monthWeeks` | body | list<integer> | no |  |
| `schedule.monthDays` | body | list<integer> | no |  |
| `schedule.startTime` | body | string | no | nullable |
| `schedule.durationInMinutes` | body | integer | no | nullable, min 1, max 1440 |
| `todoId` | body | integer | no | nullable, > 0 |

**`200`** — Replaced whole: the dates to come follow it, the tasks already fallen stay.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "todoId": 1,
    "schedule": {
        "rule": "once",
        "startDate": "2026-12-13",
        "endDate": "2026-12-13",
        "weekdays": [
            1
        ],
        "weekInterval": 1,
        "monthWeeks": [
            1
        ],
        "monthDays": [
            1
        ],
        "startTime": "07:30",
        "durationInMinutes": 45
    }
}
```

Errors: `404` No such entry on this account. · `422` A model or a schedule that does not hold, or no such category for this account.

### `DELETE /api/me/planning/tasks/{id}`

👤 `user` · **deleteTaskPlanningEntry** · `TaskPlanningController` (`App\Infrastructure\Controller\Planning\TaskPlanningController`)

A task entry gone, its dates to come with it — a task made ahead and not done. The tasks already fallen stay, done or not, as ordinary tasks.

Use case: `DeleteTaskPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted with its tasks to come; the tasks already fallen stay.

No body.

Errors: `404` No such entry on this account.

### `GET /api/me/planning/trainings`

👤 `user` · **listTrainingPlanningEntries** · `TrainingPlanningController` (`App\Infrastructure\Controller\Planning\TrainingPlanningController`)

The caller's training planning over some days: their entries, and the slots those give, each kept, missed or to come.

Use case: `ListTrainingPlanningEntriesUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `from` | query | string | yes | The first day, "YYYY-MM-DD". |
| `to` | query | string | yes | The last day, included; six weeks at most from the first. |

**`200`** — Every entry of the account, and the slots they give over those days, each kept, missed or to come.

```json
{
    "entries": [
        {
            "id": 1,
            "routineId": 1,
            "routineName": "Push day",
            "schedule": {
                "rule": "once",
                "startDate": "2026-12-13",
                "endDate": "2026-12-13",
                "weekdays": [
                    1
                ],
                "weekInterval": 1,
                "monthWeeks": [
                    1
                ],
                "monthDays": [
                    1
                ],
                "startTime": "07:30",
                "durationInMinutes": 45
            }
        }
    ],
    "slots": [
        {
            "entryId": 1,
            "day": "2026-12-13",
            "state": "endurance",
            "workoutId": 1
        }
    ]
}
```

Errors: `422` Days missing, malformed, or too far apart.

### `POST /api/me/planning/trainings`

👤 `user` · **createTrainingPlanningEntry** · `TrainingPlanningController` (`App\Infrastructure\Controller\Planning\TrainingPlanningController`)

One of the caller's routines planned on a rule of dates. Nothing is written into the workout history.

Use case: `CreateTrainingPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `routineId` | body | integer | no | > 0, default `0` |
| `schedule` | body | PlanningScheduleDataInput | no |  |
| `schedule.rule` | body | string (`once` \| `weekly` \| `monthly_weekday` \| `monthly_day`) | no | default `""` |
| `schedule.startDate` | body | string | no | default `""` |
| `schedule.endDate` | body | string | no | nullable |
| `schedule.weekdays` | body | list<integer> | no |  |
| `schedule.weekInterval` | body | integer | no | min 1, max 52, default `1` |
| `schedule.monthWeeks` | body | list<integer> | no |  |
| `schedule.monthDays` | body | list<integer> | no |  |
| `schedule.startTime` | body | string | no | nullable |
| `schedule.durationInMinutes` | body | integer | no | nullable, min 1, max 1440 |

**`201`** — Planned.

```json
{
    "id": 1,
    "routineId": 1,
    "routineName": "Push day",
    "schedule": {
        "rule": "once",
        "startDate": "2026-12-13",
        "endDate": "2026-12-13",
        "weekdays": [
            1
        ],
        "weekInterval": 1,
        "monthWeeks": [
            1
        ],
        "monthDays": [
            1
        ],
        "startTime": "07:30",
        "durationInMinutes": 45
    }
}
```

Errors: `422` No such routine on this account, or a schedule that does not hold.

### `PUT /api/me/planning/trainings/{id}`

👤 `user` · **updateTrainingPlanningEntry** · `TrainingPlanningController` (`App\Infrastructure\Controller\Planning\TrainingPlanningController`)

A training entry replaced whole. Nothing of the past is stored, so nothing of it moves: a slot kept stays kept — it is read from the workouts — and the dates to come follow the new rule.

Use case: `UpdateTrainingPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `routineId` | body | integer | no | > 0, default `0` |
| `schedule` | body | PlanningScheduleDataInput | no |  |
| `schedule.rule` | body | string (`once` \| `weekly` \| `monthly_weekday` \| `monthly_day`) | no | default `""` |
| `schedule.startDate` | body | string | no | default `""` |
| `schedule.endDate` | body | string | no | nullable |
| `schedule.weekdays` | body | list<integer> | no |  |
| `schedule.weekInterval` | body | integer | no | min 1, max 52, default `1` |
| `schedule.monthWeeks` | body | list<integer> | no |  |
| `schedule.monthDays` | body | list<integer> | no |  |
| `schedule.startTime` | body | string | no | nullable |
| `schedule.durationInMinutes` | body | integer | no | nullable, min 1, max 1440 |

**`200`** — Replaced whole: the dates to come follow it.

```json
{
    "id": 1,
    "routineId": 1,
    "routineName": "Push day",
    "schedule": {
        "rule": "once",
        "startDate": "2026-12-13",
        "endDate": "2026-12-13",
        "weekdays": [
            1
        ],
        "weekInterval": 1,
        "monthWeeks": [
            1
        ],
        "monthDays": [
            1
        ],
        "startTime": "07:30",
        "durationInMinutes": 45
    }
}
```

Errors: `404` No such entry on this account. · `422` No such routine on this account, or a schedule that does not hold.

### `DELETE /api/me/planning/trainings/{id}`

👤 `user` · **deleteTrainingPlanningEntry** · `TrainingPlanningController` (`App\Infrastructure\Controller\Planning\TrainingPlanningController`)

A training entry gone, its dates to come with it. The workouts that kept its slots stay.

Use case: `DeleteTrainingPlanningEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted; the workouts that kept its slots stay.

No body.

Errors: `404` No such entry on this account.

## Todo

### `GET /api/me/tasks`

👤 `user` · **listTasks** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

One of the account's TODOs — its default when none is named, never an archived one: root tasks with their subtasks nested, sorted by category then by priority. Not paginated — a personal todo list is small, and the sort is meaningless on a page of it.

Use case: `ListTasksUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `isDone` | query | boolean | no | False (the default) for the list, true for the completed view.; default `false` |
| `todoId` | query | integer | no | The TODO to list, active; the account's default when left out. |

**`200`** — Root tasks of that TODO with their subtasks nested, by category then by priority.

```json
[
    {
        "id": 1,
        "title": "Buy a birthday present",
        "description": "Something she would not buy herself.",
        "dueDate": "2026-12-13",
        "state": "to_do",
        "experience": 30,
        "priority": "high",
        "isFavorite": false,
        "todoId": 1,
        "category": {
            "id": 1,
            "label": "Maison",
            "isPersonal": false,
            "icon": "home",
            "stat": "strength"
        },
        "subtasks": [],
        "parentId": 1,
        "completedAt": "2026-12-13T09:30:00+01:00",
        "createdAt": "2026-12-13T09:30:00+01:00",
        "updatedAt": "2026-12-13T09:30:00+01:00"
    }
]
```

### `GET /api/me/tasks/overview`

👤 `user` · **listOverviewTasks** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

What the account has on now, across its active TODOs: the tasks due today or late, and the favourite ones whatever their date — open, or done today, kept so the day's work stays in sight ticked. A favourite done before today is not one of them. Root tasks, with their subtasks nested, sorted as a list is. What shows where is the caller's own business.

Use case: `ListOverviewTasksUseCase`.

No parameter.

**`200`** — Across the active TODOs: open tasks due today or late, open favourite ones, and those due by today done today. Root tasks, subtasks nested, by category then by priority.

```json
[
    {
        "id": 1,
        "title": "Buy a birthday present",
        "description": "Something she would not buy herself.",
        "dueDate": "2026-12-13",
        "state": "to_do",
        "experience": 30,
        "priority": "high",
        "isFavorite": false,
        "todoId": 1,
        "category": {
            "id": 1,
            "label": "Maison",
            "isPersonal": false,
            "icon": "home",
            "stat": "strength"
        },
        "subtasks": [],
        "parentId": 1,
        "completedAt": "2026-12-13T09:30:00+01:00",
        "createdAt": "2026-12-13T09:30:00+01:00",
        "updatedAt": "2026-12-13T09:30:00+01:00"
    }
]
```

### `POST /api/me/tasks`

👤 `user` · **createTask** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

The task was created. Set parentId to create a subtask.

Use case: `CreateTaskUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `title` | body | string | yes | max length 255 |
| `description` | body | string | no | nullable, max length 10000 |
| `dueDate` | body | string | no | nullable |
| `priority` | body | string (`high` \| `normal` \| `low`) | no | nullable |
| `categoryId` | body | integer | no | nullable, > 0 |
| `parentId` | body | integer | no | nullable, > 0 |
| `todoId` | body | integer | no | nullable, > 0 |

**`201`** — The task was created. Set parentId to create a subtask.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "dueDate": "2026-12-13",
    "state": "to_do",
    "experience": 30,
    "priority": "high",
    "isFavorite": false,
    "todoId": 1,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "subtasks": [],
    "parentId": 1,
    "completedAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `422` Invalid payload.

### `GET /api/me/tasks/{id}`

👤 `user` · **getTask** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

The task, with its subtasks.

Use case: `GetTaskUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The task, with its subtasks.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "dueDate": "2026-12-13",
    "state": "to_do",
    "experience": 30,
    "priority": "high",
    "isFavorite": false,
    "todoId": 1,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "subtasks": [],
    "parentId": 1,
    "completedAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such task on this account.

### `PUT /api/me/tasks/{id}`

👤 `user` · **updateTask** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

The task as it now stands.

Use case: `UpdateTaskUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `title` | body | string | yes | max length 255 |
| `description` | body | string | no | nullable, max length 10000 |
| `dueDate` | body | string | no | nullable |
| `priority` | body | string (`high` \| `normal` \| `low`) | no | nullable |
| `categoryId` | body | integer | no | nullable, > 0 |
| `todoId` | body | integer | no | nullable, > 0 |

**`200`** — The task as it now stands.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "dueDate": "2026-12-13",
    "state": "to_do",
    "experience": 30,
    "priority": "high",
    "isFavorite": false,
    "todoId": 1,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "subtasks": [],
    "parentId": 1,
    "completedAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such task on this account. · `422` Invalid payload.

### `DELETE /api/me/tasks/{id}`

👤 `user` · **deleteTask** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

Deleting means deleting: no archive, and a parent takes its subtasks with it.

Use case: `DeleteTaskUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted, with its subtasks.

No body.

Errors: `404` No such task on this account.

### `POST /api/me/tasks/{id}/complete`

👤 `user` · **completeTask** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

Ticking a task off. Never automatic: even when every subtask is done, the person closes the parent themselves.

Use case: `CompleteTaskUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The task, ticked off.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "dueDate": "2026-12-13",
    "state": "to_do",
    "experience": 30,
    "priority": "high",
    "isFavorite": false,
    "todoId": 1,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "subtasks": [],
    "parentId": 1,
    "completedAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such task on this account. · `422` A subtask is still open.

### `POST /api/me/tasks/{id}/reopen`

👤 `user` · **reopenTask** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

Putting a task back on the list — the way out of a mis-click, and what makes the completed view more than an archive.

Use case: `ReopenTaskUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The task, back on the list.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "dueDate": "2026-12-13",
    "state": "to_do",
    "experience": 30,
    "priority": "high",
    "isFavorite": false,
    "todoId": 1,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "subtasks": [],
    "parentId": 1,
    "completedAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such task on this account.

### `POST /api/me/tasks/{id}/favorite`

👤 `user` · **favoriteTask** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

Starring a task: the dashboard shows it, whatever its TODO and its date, until it is done.

Use case: `FavoriteTaskUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The task, starred.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "dueDate": "2026-12-13",
    "state": "to_do",
    "experience": 30,
    "priority": "high",
    "isFavorite": false,
    "todoId": 1,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "subtasks": [],
    "parentId": 1,
    "completedAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such task on this account. · `422` A subtask, or a task in an archived TODO.

### `POST /api/me/tasks/{id}/unfavorite`

👤 `user` · **unfavoriteTask** · `TaskController` (`App\Infrastructure\Controller\Todo\TaskController`)

Taking a task's star back.

Use case: `UnfavoriteTaskUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The task, its star taken back.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "description": "Something she would not buy herself.",
    "dueDate": "2026-12-13",
    "state": "to_do",
    "experience": 30,
    "priority": "high",
    "isFavorite": false,
    "todoId": 1,
    "category": {
        "id": 1,
        "label": "Maison",
        "isPersonal": false,
        "icon": "home",
        "stat": "strength"
    },
    "subtasks": [],
    "parentId": 1,
    "completedAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such task on this account. · `422` A subtask, or a task in an archived TODO.

### `GET /api/me/todos`

👤 `user` · **listTodos** · `TodoController` (`App\Infrastructure\Controller\Todo\TodoController`)

The account's TODOs — the active ones, the archived ones, or all — « A faire » first, then by title.

Use case: `ListTodosUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `status` | query | string (`active` \| `archived`) | no | active or archived; every TODO when left out. |

**`200`** — The TODOs, the default first, then by title.

```json
[
    {
        "id": 1,
        "title": "Buy a birthday present",
        "status": "active",
        "isDefault": false,
        "createdAt": "2026-12-13T09:30:00+01:00",
        "updatedAt": "2026-12-13T09:30:00+01:00"
    }
]
```

### `POST /api/me/todos`

👤 `user` · **createTodo** · `TodoController` (`App\Infrastructure\Controller\Todo\TodoController`)

The TODO, active.

Use case: `CreateTodoUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `title` | body | string | no | max length 125, default `""` |

**`201`** — The TODO, active.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "status": "active",
    "isDefault": false,
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `422` No title, too long, or one of the account's TODOs already has it.

### `PUT /api/me/todos/{id}`

👤 `user` · **updateTodo** · `TodoController` (`App\Infrastructure\Controller\Todo\TodoController`)

Renaming a TODO — the default included.

Use case: `UpdateTodoUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `title` | body | string | no | max length 125, default `""` |

**`200`** — The TODO, renamed.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "status": "active",
    "isDefault": false,
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such TODO on this account. · `422` Archived, or the title is refused.

### `POST /api/me/todos/{id}/archive`

👤 `user` · **archiveTodo** · `TodoController` (`App\Infrastructure\Controller\Todo\TodoController`)

Putting a TODO away. Its tasks show nowhere from then on and nothing in it changes; the persister says it was archived, and its planning entries go (DeleteTodoPlanningEntriesEventHandler).

Use case: `ArchiveTodoUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The TODO, archived; its planning entries are gone.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "status": "active",
    "isDefault": false,
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such TODO on this account. · `422` The default TODO is never archived.

### `POST /api/me/todos/{id}/reactivate`

👤 `user` · **reactivateTodo** · `TodoController` (`App\Infrastructure\Controller\Todo\TodoController`)

Taking an archived TODO back out: its tasks show again. Its planning does not come back — the entries went with the archiving.

Use case: `ReactivateTodoUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The TODO, active again.

```json
{
    "id": 1,
    "title": "Buy a birthday present",
    "status": "active",
    "isDefault": false,
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such TODO on this account.

### `DELETE /api/me/todos/{id}`

👤 `user` · **deleteTodo** · `TodoController` (`App\Infrastructure\Controller\Todo\TodoController`)

Deleting a TODO, archived or not, and with it — by the database's cascade — its tasks and the planning entries making them. The front asks first, and says the tasks go too.

Use case: `DeleteTodoUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted, with its tasks and its planning entries.

No body.

Errors: `404` No such TODO on this account. · `422` The default TODO is never deleted.

## Tracking

### `GET /api/admin/hydration/presets`

🛡️ `admin` · **listPresets** · `AdminHydrationPresetController` (`App\Infrastructure\Controller\Tracking\Hydration\Admin\AdminHydrationPresetController`)

The shortcuts, smallest volume first. The same set for everyone.

Use case: `ListHydrationPresetsUseCase`.

No parameter.

**`200`** — The shortcuts, smallest volume first.

```json
[
    {
        "id": 1,
        "icon": "glass",
        "volumeInMillilitres": 1
    }
]
```

### `POST /api/admin/hydration/presets`

🛡️ `admin` · **createPreset** · `AdminHydrationPresetController` (`App\Infrastructure\Controller\Tracking\Hydration\Admin\AdminHydrationPresetController`)

The shortcut, offered to everyone from now on.

Use case: `CreateHydrationPresetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `icon` | body | string (`glass` \| `bottle` \| `mug` \| `can` \| `carafe` \| `soda_cup`) | yes |  |
| `volumeInMillilitres` | body | integer | yes | min 1, max 5000 |

**`201`** — The shortcut, offered to everyone from now on.

```json
{
    "id": 1,
    "icon": "glass",
    "volumeInMillilitres": 1
}
```

Errors: `422` Unknown icon, or volume out of range.

### `PUT /api/admin/hydration/presets/{id}`

🛡️ `admin` · **updatePreset** · `AdminHydrationPresetController` (`App\Infrastructure\Controller\Tracking\Hydration\Admin\AdminHydrationPresetController`)

Correcting a shortcut changes what the next tap logs, and nothing about what was logged before: an entry copied its volume rather than pointing here.

Use case: `UpdateHydrationPresetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `icon` | body | string (`glass` \| `bottle` \| `mug` \| `can` \| `carafe` \| `soda_cup`) | yes |  |
| `volumeInMillilitres` | body | integer | yes | min 1, max 5000 |

**`200`** — The shortcut. What was already logged with it does not change.

```json
{
    "id": 1,
    "icon": "glass",
    "volumeInMillilitres": 1
}
```

Errors: `404` No such shortcut. · `422` Unknown icon, or volume out of range.

### `DELETE /api/admin/hydration/presets/{id}`

🛡️ `admin` · **deletePreset** · `AdminHydrationPresetController` (`App\Infrastructure\Controller\Tracking\Hydration\Admin\AdminHydrationPresetController`)

Deleting a shortcut is always allowed — unlike a common category. An entry copies the volume it logged rather than pointing at the shortcut, so removing one removes a button and nothing else. Nobody's past changes. That is the whole reason the copy was chosen over a relation, and it is worth remembering before anyone "normalises" it.

Use case: `DeleteHydrationPresetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted. Nobody’s past changes.

No body.

Errors: `404` No such shortcut.

### `GET /api/me/hydration/today`

👤 `user` · **getToday** · `HydrationController` (`App\Infrastructure\Controller\Tracking\Hydration\HydrationController`)

The day in progress. It writes nothing: a day exists from the moment something is logged on it, and merely looking at the widget is not logging.

Use case: `GetHydrationDayUseCase`.

No parameter.

**`200`** — The day in progress, its goal, and everything logged on it.

```json
{
    "day": "2026-12-13",
    "goalInMillilitres": 1,
    "totalInMillilitres": 12,
    "entries": [
        {
            "id": 1,
            "volumeInMillilitres": 1,
            "recordedAt": "2026-12-13T09:30:00+01:00"
        }
    ]
}
```

### `POST /api/me/hydration/entries`

👤 `user` · **createEntry** · `HydrationController` (`App\Infrastructure\Controller\Tracking\Hydration\HydrationController`)

Logging something drunk. Always on the day in progress: there is no way to write to another. It answers with the whole day rather than the entry alone — the widget shows a total and a goal, and one round trip is enough to refresh both.

Use case: `CreateHydrationEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `volumeInMillilitres` | body | integer | yes | min 1, max 5000 |

**`201`** — Logged on the day in progress, whatever day the caller thinks it is.

```json
{
    "day": "2026-12-13",
    "goalInMillilitres": 1,
    "totalInMillilitres": 12,
    "entries": [
        {
            "id": 1,
            "volumeInMillilitres": 1,
            "recordedAt": "2026-12-13T09:30:00+01:00"
        }
    ]
}
```

Errors: `422` Volume out of range.

### `PUT /api/me/hydration/entries/{id}`

👤 `user` · **updateEntry** · `HydrationController` (`App\Infrastructure\Controller\Tracking\Hydration\HydrationController`)

The day, with the entry corrected.

Use case: `UpdateHydrationEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `volumeInMillilitres` | body | integer | yes | min 1, max 5000 |

**`200`** — The day, with the entry corrected.

```json
{
    "day": "2026-12-13",
    "goalInMillilitres": 1,
    "totalInMillilitres": 12,
    "entries": [
        {
            "id": 1,
            "volumeInMillilitres": 1,
            "recordedAt": "2026-12-13T09:30:00+01:00"
        }
    ]
}
```

Errors: `404` No such entry on this account. · `422` Volume out of range, or an entry from a past day.

### `DELETE /api/me/hydration/entries/{id}`

👤 `user` · **deleteEntry** · `HydrationController` (`App\Infrastructure\Controller\Tracking\Hydration\HydrationController`)

Removing something logged by mistake. The day itself stays, goal and all: it is the record that a day happened, and an empty day is a fact too.

Use case: `DeleteHydrationEntryUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The day, without the entry.

```json
{
    "day": "2026-12-13",
    "goalInMillilitres": 1,
    "totalInMillilitres": 12,
    "entries": [
        {
            "id": 1,
            "volumeInMillilitres": 1,
            "recordedAt": "2026-12-13T09:30:00+01:00"
        }
    ]
}
```

Errors: `404` No such entry on this account. · `422` An entry from a past day.

### `GET /api/hydration/presets`

👤 `user` · **listPresets** · `HydrationPresetController` (`App\Infrastructure\Controller\Tracking\Hydration\HydrationPresetController`)

The shortcuts, smallest volume first. The same set for everyone.

Use case: `ListHydrationPresetsUseCase`.

No parameter.

**`200`** — The shortcuts, smallest volume first.

```json
[
    {
        "id": 1,
        "icon": "glass",
        "volumeInMillilitres": 1
    }
]
```

### `GET /api/me/sleep/today`

👤 `user` · **getToday** · `SleepController` (`App\Infrastructure\Controller\Tracking\Sleep\SleepController`)

The night of the day in progress, or nothing. Deliberately not "the last night noted", which is what the weight tracker answers: a weight persists, a night does not. Yesterday's seven hours say nothing about how someone is today, and showing them would be showing a number that has stopped being true. It writes nothing: a night exists from the moment it is noted, and looking at the widget is not noting one.

Use case: `GetSleepNightUseCase`.

No parameter.

**`200`** — The night of the day in progress. Everything but the day is null when none was noted.

```json
{
    "day": "2026-12-13",
    "bedtimeAt": "2026-12-13T09:30:00+01:00",
    "wakeUpAt": "2026-12-13T09:30:00+01:00",
    "durationInMinutes": 45,
    "moodRating": 1
}
```

### `PUT /api/me/sleep/today`

👤 `user` · **saveToday** · `SleepController` (`App\Infrastructure\Controller\Tracking\Sleep\SleepController`)

Noting the night one woke up from this morning. One use case, not a create and an update: the night is keyed on its day, so the caller cannot know which of the two it is asking for and must not have to. The day is never named by the caller. Whatever day a long-open page thinks it is, this writes to the one in progress.

Use case: `SaveSleepNightUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `bedtime` | body | string | yes |  |
| `wakeUpTime` | body | string | yes |  |
| `moodRating` | body | integer | no | nullable, min 1, max 5 |

**`200`** — The night, noted or corrected, whatever day the caller thinks it is.

```json
{
    "day": "2026-12-13",
    "bedtimeAt": "2026-12-13T09:30:00+01:00",
    "wakeUpAt": "2026-12-13T09:30:00+01:00",
    "durationInMinutes": 45,
    "moodRating": 1
}
```

Errors: `422` A malformed time, a mood outside 1-5, or a night of an implausible length.

### `GET /api/me/steps/today`

👤 `user` · **getToday** · `StepController` (`App\Infrastructure\Controller\Tracking\Step\StepController`)

The count of the day in progress, or nothing yet. Deliberately today's, not "the last day walked": steps are counted against a daily goal, and yesterday's total says nothing about today's progress. It writes nothing — a day exists from the moment it is recorded, and looking at the widget is not recording one.

Use case: `GetStepDayUseCase`.

No parameter.

**`200`** — Today's step count and goal. The count is null when nothing has been recorded yet.

```json
{
    "day": "2026-12-13",
    "goalInSteps": 8000,
    "countInSteps": 2,
    "source": "manual"
}
```

### `PUT /api/me/steps/today`

👤 `user` · **saveToday** · `StepController` (`App\Infrastructure\Controller\Tracking\Step\StepController`)

Recording today's step count. One use case, not a create and an update: the count is a running total keyed on its day, so saving twice is correcting the first — and a single idempotent write cannot be raced into two rows the way a create-then-update pair can. The day is never named by the caller. Whatever day a long-open page thinks it is, this writes to the one in progress. The count is set to what was typed, never added to it: the same total the person read off their watch, and the same total a mobile sync will one day send.

Use case: `SaveStepDayUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `countInSteps` | body | integer | yes | min 0, max 200000 |

**`200`** — Today's count, recorded or corrected, whatever day the caller thinks it is.

```json
{
    "day": "2026-12-13",
    "goalInSteps": 8000,
    "countInSteps": 2,
    "source": "manual"
}
```

Errors: `422` Step count out of range.

### `GET /api/me/weight/latest`

👤 `user` · **getLatest** · `WeightController` (`App\Infrastructure\Controller\Tracking\Weight\WeightController`)

The last known weight — not today's. Someone who skipped three days still sees where they stand; showing nothing until they step on the scale would tell them the least on the day they most want to know.

Use case: `GetLatestWeightUseCase`.

No parameter.

**`200`** — The last known weight with the day it belongs to. Every field is null when none was ever recorded.

```json
{
    "weightInKilograms": 72.5,
    "day": "2026-12-13",
    "recordedAt": "2026-12-13T09:30:00+01:00",
    "isFromToday": false
}
```

### `PUT /api/me/weight/today`

👤 `user` · **saveToday** · `WeightController` (`App\Infrastructure\Controller\Tracking\Weight\WeightController`)

Writing today's weight. One use case, not a create and an update, because from the person's side there is one gesture: they step on the scale and record what it says. There is one weight per day, so doing it twice is correcting the first — and a single idempotent write cannot be raced into two rows the way a create-then-update pair can. The day is never named by the caller. Whatever day a long-open page thinks it is, this writes to the one in progress.

Use case: `SaveWeightUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `weightInKilograms` | body | number | yes | min 20, max 400 |

**`200`** — Today's weight, recorded or corrected, whatever day the caller thinks it is.

```json
{
    "weightInKilograms": 72.5,
    "day": "2026-12-13",
    "recordedAt": "2026-12-13T09:30:00+01:00",
    "isFromToday": false
}
```

Errors: `422` Weight out of range.

## Training

### `GET /api/admin/workouts/equipments`

🛡️ `admin` · **listEquipments** · `AdminEquipmentController` (`App\Infrastructure\Controller\Training\Admin\AdminEquipmentController`)

Every equipment for the back-office, active and retired alike, by name. Not paginated: reference data an administrator keeps in a few dozen rows.

Use case: `ListEquipmentsForAdminUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `isActive` | query | boolean | no |  |
| `hasWeight` | query | boolean | no |  |
| `hasDistance` | query | boolean | no |  |

**`200`** — Every equipment by name; the optional isActive, hasWeight and hasDistance filters combine.

```json
[
    {
        "id": 1,
        "name": "Barre olympique",
        "hasWeight": false,
        "hasDistance": false,
        "isActive": false
    }
]
```

### `POST /api/admin/workouts/equipments`

🛡️ `admin` · **createEquipment** · `AdminEquipmentController` (`App\Infrastructure\Controller\Training\Admin\AdminEquipmentController`)

Adding an equipment, offered to new movements at once.

Use case: `CreateEquipmentUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | yes | max length 128 |
| `hasWeight` | body | boolean | no | default `false` |
| `hasDistance` | body | boolean | no | default `false` |

**`201`** — Created, and active.

```json
{
    "id": 1,
    "name": "Barre olympique",
    "hasWeight": false,
    "hasDistance": false,
    "isActive": false
}
```

Errors: `422` Blank or already-used name.

### `PUT /api/admin/workouts/equipments/{id}`

🛡️ `admin` · **updateEquipment** · `AdminEquipmentController` (`App\Infrastructure\Controller\Training\Admin\AdminEquipmentController`)

Reconfiguring an equipment. Its flags change what the next movements track; nothing logged is rewritten.

Use case: `UpdateEquipmentUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | yes | max length 128 |
| `hasWeight` | body | boolean | no | default `false` |
| `hasDistance` | body | boolean | no | default `false` |

**`200`** — Updated.

```json
{
    "id": 1,
    "name": "Barre olympique",
    "hasWeight": false,
    "hasDistance": false,
    "isActive": false
}
```

Errors: `404` No such equipment. · `422` Blank or already-used name.

### `POST /api/admin/workouts/equipments/{id}/deactivate`

🛡️ `admin` · **deactivateEquipment** · `AdminEquipmentController` (`App\Infrastructure\Controller\Training\Admin\AdminEquipmentController`)

Retiring an equipment. It stops being offered to new movements; the movements already done with it keep it.

Use case: `DeactivateEquipmentUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — No longer offered to new movements.

```json
{
    "id": 1,
    "name": "Barre olympique",
    "hasWeight": false,
    "hasDistance": false,
    "isActive": false
}
```

Errors: `404` No such equipment.

### `POST /api/admin/workouts/equipments/{id}/activate`

🛡️ `admin` · **activateEquipment** · `AdminEquipmentController` (`App\Infrastructure\Controller\Training\Admin\AdminEquipmentController`)

Offering a retired equipment to new movements again.

Use case: `ActivateEquipmentUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — Offered to new movements again.

```json
{
    "id": 1,
    "name": "Barre olympique",
    "hasWeight": false,
    "hasDistance": false,
    "isActive": false
}
```

Errors: `404` No such equipment.

### `DELETE /api/admin/workouts/equipments/{id}`

🛡️ `admin` · **deleteEquipment** · `AdminEquipmentController` (`App\Infrastructure\Controller\Training\Admin\AdminEquipmentController`)

Deleting an equipment no movement is done with. One a movement uses is refused — anyone's movement, not only the common ones: deactivating is the way to retire it.

Use case: `DeleteEquipmentUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such equipment. · `422` A movement is done with it.

### `GET /api/admin/workouts/movements`

🛡️ `admin` · **listMovements** · `AdminMovementController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementController`)

Every common movement for the back-office, active and retired alike, by name. What people will create for themselves never shows here. Not paginated: reference data in the tens of rows.

Use case: `ListMovementsForAdminUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `isActive` | query | boolean | no |  |
| `movementFamilyId` | query | integer | no |  |
| `muscleGroupId` | query | integer | no |  |
| `muscleId` | query | integer | no |  |
| `equipmentId` | query | integer | no |  |

**`200`** — Every common movement by name; the optional filters combine, and a muscle or group matches as primary or secondary.

```json
[
    {
        "id": 1,
        "name": "Développé couché",
        "description": "Something she would not buy herself.",
        "videoUrl": "https://www.youtube.com/watch?v=…",
        "movementFamilyId": 1,
        "movementFamilyName": "Développé",
        "movementFamilyIsActive": false,
        "primaryMuscle": {
            "id": 1,
            "name": "Grand pectoral",
            "isActive": false,
            "muscleGroupId": 1,
            "muscleGroupName": "Pectoraux",
            "muscleGroupIsActive": false
        },
        "secondaryMuscles": [
            {
                "id": 1,
                "name": "Grand pectoral",
                "isActive": false,
                "muscleGroupId": 1,
                "muscleGroupName": "Pectoraux",
                "muscleGroupIsActive": false
            }
        ],
        "equipments": [
            {
                "id": 1,
                "name": "Barre olympique",
                "hasWeight": false,
                "hasDistance": false,
                "isActive": false
            }
        ],
        "tracksReps": false,
        "tracksWeight": false,
        "tracksDuration": false,
        "tracksDistance": false,
        "isUnilateral": false,
        "primaryStat": "strength",
        "secondaryStats": [
            "endurance"
        ],
        "experienceBase": 1,
        "isActive": false
    }
]
```

### `POST /api/admin/workouts/movements`

🛡️ `admin` · **createMovement** · `AdminMovementController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementController`)

Adding a common movement, offered to everyone at once.

Use case: `CreateMovementUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | yes | max length 128 |
| `movementFamilyId` | body | integer | yes |  |
| `primaryMuscleId` | body | integer | yes |  |
| `description` | body | string | no | Trimmed; blank means none.; nullable, max length 5000 |
| `videoUrl` | body | string | no | Trimmed; blank means none.; nullable, max length 512 |
| `secondaryMuscleIds` | body | list<integer> | no |  |
| `equipmentIds` | body | list<integer> | no |  |
| `tracksReps` | body | boolean | no | default `false` |
| `tracksWeight` | body | boolean | no | default `false` |
| `tracksDuration` | body | boolean | no | default `false` |
| `tracksDistance` | body | boolean | no | default `false` |
| `isUnilateral` | body | boolean | no | default `false` |
| `primaryStat` | body | string (`strength` \| `endurance` \| `agility`) | no | default `""` |
| `secondaryStats` | body | list<string> | no |  |
| `experienceBase` | body | number | yes | min 0.01, max 1000; two decimals kept |

**`201`** — Created, and active.

```json
{
    "id": 1,
    "name": "Développé couché",
    "description": "Something she would not buy herself.",
    "videoUrl": "https://www.youtube.com/watch?v=…",
    "movementFamilyId": 1,
    "movementFamilyName": "Développé",
    "movementFamilyIsActive": false,
    "primaryMuscle": {
        "id": 1,
        "name": "Grand pectoral",
        "isActive": false,
        "muscleGroupId": 1,
        "muscleGroupName": "Pectoraux",
        "muscleGroupIsActive": false
    },
    "secondaryMuscles": [
        {
            "id": 1,
            "name": "Grand pectoral",
            "isActive": false,
            "muscleGroupId": 1,
            "muscleGroupName": "Pectoraux",
            "muscleGroupIsActive": false
        }
    ],
    "equipments": [
        {
            "id": 1,
            "name": "Barre olympique",
            "hasWeight": false,
            "hasDistance": false,
            "isActive": false
        }
    ],
    "tracksReps": false,
    "tracksWeight": false,
    "tracksDuration": false,
    "tracksDistance": false,
    "isUnilateral": false,
    "primaryStat": "strength",
    "secondaryStats": [
        "endurance"
    ],
    "experienceBase": 1,
    "isActive": false
}
```

Errors: `422` Invalid definition: name, family, muscles, equipments or measure.

### `PUT /api/admin/workouts/movements/{id}`

🛡️ `admin` · **updateMovement** · `AdminMovementController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementController`)

Reconfiguring a common movement. What it held and has been retired since may stay on it; what it takes on has to be available.

Use case: `UpdateMovementUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | yes | max length 128 |
| `movementFamilyId` | body | integer | yes |  |
| `primaryMuscleId` | body | integer | yes |  |
| `description` | body | string | no | Trimmed; blank means none.; nullable, max length 5000 |
| `videoUrl` | body | string | no | Trimmed; blank means none.; nullable, max length 512 |
| `secondaryMuscleIds` | body | list<integer> | no |  |
| `equipmentIds` | body | list<integer> | no |  |
| `tracksReps` | body | boolean | no | default `false` |
| `tracksWeight` | body | boolean | no | default `false` |
| `tracksDuration` | body | boolean | no | default `false` |
| `tracksDistance` | body | boolean | no | default `false` |
| `isUnilateral` | body | boolean | no | default `false` |
| `primaryStat` | body | string (`strength` \| `endurance` \| `agility`) | no | default `""` |
| `secondaryStats` | body | list<string> | no |  |
| `experienceBase` | body | number | yes | min 0.01, max 1000; two decimals kept |

**`200`** — Updated.

```json
{
    "id": 1,
    "name": "Développé couché",
    "description": "Something she would not buy herself.",
    "videoUrl": "https://www.youtube.com/watch?v=…",
    "movementFamilyId": 1,
    "movementFamilyName": "Développé",
    "movementFamilyIsActive": false,
    "primaryMuscle": {
        "id": 1,
        "name": "Grand pectoral",
        "isActive": false,
        "muscleGroupId": 1,
        "muscleGroupName": "Pectoraux",
        "muscleGroupIsActive": false
    },
    "secondaryMuscles": [
        {
            "id": 1,
            "name": "Grand pectoral",
            "isActive": false,
            "muscleGroupId": 1,
            "muscleGroupName": "Pectoraux",
            "muscleGroupIsActive": false
        }
    ],
    "equipments": [
        {
            "id": 1,
            "name": "Barre olympique",
            "hasWeight": false,
            "hasDistance": false,
            "isActive": false
        }
    ],
    "tracksReps": false,
    "tracksWeight": false,
    "tracksDuration": false,
    "tracksDistance": false,
    "isUnilateral": false,
    "primaryStat": "strength",
    "secondaryStats": [
        "endurance"
    ],
    "experienceBase": 1,
    "isActive": false
}
```

Errors: `404` No such common movement. · `422` Invalid definition: name, family, muscles, equipments or measure.

### `POST /api/admin/workouts/movements/{id}/deactivate`

🛡️ `admin` · **deactivateMovement** · `AdminMovementController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementController`)

Retiring a movement. It stops being offered; what was already logged with it keeps it.

Use case: `DeactivateMovementUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — No longer offered.

```json
{
    "id": 1,
    "name": "Développé couché",
    "description": "Something she would not buy herself.",
    "videoUrl": "https://www.youtube.com/watch?v=…",
    "movementFamilyId": 1,
    "movementFamilyName": "Développé",
    "movementFamilyIsActive": false,
    "primaryMuscle": {
        "id": 1,
        "name": "Grand pectoral",
        "isActive": false,
        "muscleGroupId": 1,
        "muscleGroupName": "Pectoraux",
        "muscleGroupIsActive": false
    },
    "secondaryMuscles": [
        {
            "id": 1,
            "name": "Grand pectoral",
            "isActive": false,
            "muscleGroupId": 1,
            "muscleGroupName": "Pectoraux",
            "muscleGroupIsActive": false
        }
    ],
    "equipments": [
        {
            "id": 1,
            "name": "Barre olympique",
            "hasWeight": false,
            "hasDistance": false,
            "isActive": false
        }
    ],
    "tracksReps": false,
    "tracksWeight": false,
    "tracksDuration": false,
    "tracksDistance": false,
    "isUnilateral": false,
    "primaryStat": "strength",
    "secondaryStats": [
        "endurance"
    ],
    "experienceBase": 1,
    "isActive": false
}
```

Errors: `404` No such common movement.

### `POST /api/admin/workouts/movements/{id}/activate`

🛡️ `admin` · **activateMovement** · `AdminMovementController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementController`)

Offering a retired movement again — provided its family is active too.

Use case: `ActivateMovementUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — Offered again.

```json
{
    "id": 1,
    "name": "Développé couché",
    "description": "Something she would not buy herself.",
    "videoUrl": "https://www.youtube.com/watch?v=…",
    "movementFamilyId": 1,
    "movementFamilyName": "Développé",
    "movementFamilyIsActive": false,
    "primaryMuscle": {
        "id": 1,
        "name": "Grand pectoral",
        "isActive": false,
        "muscleGroupId": 1,
        "muscleGroupName": "Pectoraux",
        "muscleGroupIsActive": false
    },
    "secondaryMuscles": [
        {
            "id": 1,
            "name": "Grand pectoral",
            "isActive": false,
            "muscleGroupId": 1,
            "muscleGroupName": "Pectoraux",
            "muscleGroupIsActive": false
        }
    ],
    "equipments": [
        {
            "id": 1,
            "name": "Barre olympique",
            "hasWeight": false,
            "hasDistance": false,
            "isActive": false
        }
    ],
    "tracksReps": false,
    "tracksWeight": false,
    "tracksDuration": false,
    "tracksDistance": false,
    "isUnilateral": false,
    "primaryStat": "strength",
    "secondaryStats": [
        "endurance"
    ],
    "experienceBase": 1,
    "isActive": false
}
```

Errors: `404` No such common movement.

### `DELETE /api/admin/workouts/movements/{id}`

🛡️ `admin` · **deleteMovement** · `AdminMovementController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementController`)

Deleting a common movement no workout logged. One a workout used is refused — anyone's workout: deactivating is the way to retire it, and the history keeps it.

Use case: `DeleteMovementUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such common movement. · `422` A workout logged it.

### `GET /api/admin/workouts/movement-families`

🛡️ `admin` · **listMovementFamilies** · `AdminMovementFamilyController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementFamilyController`)

Every movement family, active and retired alike, by name. Not paginated: reference data an administrator keeps in a few dozen rows.

Use case: `ListMovementFamiliesForAdminUseCase`.

No parameter.

**`200`** — Every movement family by name, active or not.

```json
[
    {
        "id": 1,
        "name": "Développé",
        "isActive": false
    }
]
```

### `POST /api/admin/workouts/movement-families`

🛡️ `admin` · **createMovementFamily** · `AdminMovementFamilyController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementFamilyController`)

Adding a movement family, active at once and empty until movements are put in it.

Use case: `CreateMovementFamilyUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | yes | max length 128 |

**`201`** — Created, and active.

```json
{
    "id": 1,
    "name": "Développé",
    "isActive": false
}
```

Errors: `422` Blank or already-used name.

### `PUT /api/admin/workouts/movement-families/{id}`

🛡️ `admin` · **updateMovementFamily** · `AdminMovementFamilyController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementFamilyController`)

Renaming a movement family.

Use case: `UpdateMovementFamilyUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | yes | max length 128 |

**`200`** — Updated.

```json
{
    "id": 1,
    "name": "Développé",
    "isActive": false
}
```

Errors: `404` No such movement family. · `422` Blank or already-used name.

### `POST /api/admin/workouts/movement-families/{id}/deactivate`

🛡️ `admin` · **deactivateMovementFamily** · `AdminMovementFamilyController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementFamilyController`)

Retiring a movement family. Every movement in it stops being offered, without its own flag changing: reactivating the family gives them back exactly as they were.

Use case: `DeactivateMovementFamilyUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — No longer offered, nor its movements.

```json
{
    "id": 1,
    "name": "Développé",
    "isActive": false
}
```

Errors: `404` No such movement family.

### `POST /api/admin/workouts/movement-families/{id}/activate`

🛡️ `admin` · **activateMovementFamily** · `AdminMovementFamilyController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementFamilyController`)

Offering a retired movement family — and the active movements in it — again.

Use case: `ActivateMovementFamilyUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — Offered again.

```json
{
    "id": 1,
    "name": "Développé",
    "isActive": false
}
```

Errors: `404` No such movement family.

### `DELETE /api/admin/workouts/movement-families/{id}`

🛡️ `admin` · **deleteMovementFamily** · `AdminMovementFamilyController` (`App\Infrastructure\Controller\Training\Admin\AdminMovementFamilyController`)

Deleting a movement family, once it is empty. A family still holding movements — anyone's, active or not — is refused: every movement sits in a family, and the answer to "retire it anyway" is deactivating it.

Use case: `DeleteMovementFamilyUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such movement family. · `422` Movements still sit in it.

### `GET /api/admin/workouts/muscles`

🛡️ `admin` · **listMuscles** · `AdminMuscleController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleController`)

Every muscle for the back-office, active and retired alike, by group then by name. Not paginated: reference data an administrator keeps in a few dozen rows.

Use case: `ListMusclesForAdminUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `isActive` | query | boolean | no |  |
| `muscleGroupId` | query | integer | no |  |

**`200`** — Every muscle by group then name; the optional isActive (the muscle's own flag) and muscleGroupId filters combine.

```json
[
    {
        "id": 1,
        "name": "Grand pectoral",
        "isActive": false,
        "muscleGroupId": 1,
        "muscleGroupName": "Pectoraux",
        "muscleGroupIsActive": false
    }
]
```

### `POST /api/admin/workouts/muscles`

🛡️ `admin` · **createMuscle** · `AdminMuscleController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleController`)

Adding a muscle to an active group.

Use case: `CreateMuscleUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | yes | max length 128 |
| `muscleGroupId` | body | integer | yes |  |

**`201`** — Created, and active.

```json
{
    "id": 1,
    "name": "Grand pectoral",
    "isActive": false,
    "muscleGroupId": 1,
    "muscleGroupName": "Pectoraux",
    "muscleGroupIsActive": false
}
```

Errors: `422` Blank or already-used name, or a group that is missing or inactive.

### `PUT /api/admin/workouts/muscles/{id}`

🛡️ `admin` · **updateMuscle** · `AdminMuscleController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleController`)

Renaming a muscle, or moving it to another active group.

Use case: `UpdateMuscleUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | yes | max length 128 |
| `muscleGroupId` | body | integer | yes |  |

**`200`** — Updated.

```json
{
    "id": 1,
    "name": "Grand pectoral",
    "isActive": false,
    "muscleGroupId": 1,
    "muscleGroupName": "Pectoraux",
    "muscleGroupIsActive": false
}
```

Errors: `404` No such muscle. · `422` Blank or already-used name, or a group that is missing or inactive.

### `POST /api/admin/workouts/muscles/{id}/deactivate`

🛡️ `admin` · **deactivateMuscle** · `AdminMuscleController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleController`)

Retiring a muscle. It stops being offered to new movements; the movements already targeting it keep it.

Use case: `DeactivateMuscleUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — No longer offered to new movements.

```json
{
    "id": 1,
    "name": "Grand pectoral",
    "isActive": false,
    "muscleGroupId": 1,
    "muscleGroupName": "Pectoraux",
    "muscleGroupIsActive": false
}
```

Errors: `404` No such muscle.

### `POST /api/admin/workouts/muscles/{id}/activate`

🛡️ `admin` · **activateMuscle** · `AdminMuscleController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleController`)

Offering a retired muscle to new movements again — provided its group is active too.

Use case: `ActivateMuscleUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — Offered to new movements again.

```json
{
    "id": 1,
    "name": "Grand pectoral",
    "isActive": false,
    "muscleGroupId": 1,
    "muscleGroupName": "Pectoraux",
    "muscleGroupIsActive": false
}
```

Errors: `404` No such muscle.

### `DELETE /api/admin/workouts/muscles/{id}`

🛡️ `admin` · **deleteMuscle** · `AdminMuscleController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleController`)

Deleting a muscle no movement targets, as primary or secondary. One in use is refused — anyone's movement, not only the common ones: deactivating is the way to retire it.

Use case: `DeleteMuscleUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such muscle. · `422` A movement targets it.

### `GET /api/admin/workouts/muscle-groups`

🛡️ `admin` · **listMuscleGroups** · `AdminMuscleGroupController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleGroupController`)

Every muscle group, active and retired alike, by name. Not paginated: reference data an administrator keeps in a few dozen rows.

Use case: `ListMuscleGroupsForAdminUseCase`.

No parameter.

**`200`** — Every muscle group by name, active or not.

```json
[
    {
        "id": 1,
        "name": "Pectoraux",
        "isActive": false
    }
]
```

### `POST /api/admin/workouts/muscle-groups`

🛡️ `admin` · **createMuscleGroup** · `AdminMuscleGroupController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleGroupController`)

Adding a muscle group, active at once and empty until muscles are put in it.

Use case: `CreateMuscleGroupUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | yes | max length 128 |

**`201`** — Created, and active.

```json
{
    "id": 1,
    "name": "Pectoraux",
    "isActive": false
}
```

Errors: `422` Blank or already-used name.

### `PUT /api/admin/workouts/muscle-groups/{id}`

🛡️ `admin` · **updateMuscleGroup** · `AdminMuscleGroupController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleGroupController`)

Renaming a muscle group.

Use case: `UpdateMuscleGroupUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | yes | max length 128 |

**`200`** — Updated.

```json
{
    "id": 1,
    "name": "Pectoraux",
    "isActive": false
}
```

Errors: `404` No such muscle group. · `422` Blank or already-used name.

### `POST /api/admin/workouts/muscle-groups/{id}/deactivate`

🛡️ `admin` · **deactivateMuscleGroup** · `AdminMuscleGroupController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleGroupController`)

Retiring a muscle group. Every muscle in it stops being offered to new movements, without its own flag changing: reactivating the group gives them back exactly as they were.

Use case: `DeactivateMuscleGroupUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — No longer offered to new movements.

```json
{
    "id": 1,
    "name": "Pectoraux",
    "isActive": false
}
```

Errors: `404` No such muscle group.

### `POST /api/admin/workouts/muscle-groups/{id}/activate`

🛡️ `admin` · **activateMuscleGroup** · `AdminMuscleGroupController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleGroupController`)

Offering a retired muscle group — and the active muscles in it — to new movements again.

Use case: `ActivateMuscleGroupUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — Offered to new movements again.

```json
{
    "id": 1,
    "name": "Pectoraux",
    "isActive": false
}
```

Errors: `404` No such muscle group.

### `DELETE /api/admin/workouts/muscle-groups/{id}`

🛡️ `admin` · **deleteMuscleGroup** · `AdminMuscleGroupController` (`App\Infrastructure\Controller\Training\Admin\AdminMuscleGroupController`)

Deleting a muscle group, once it is empty. A group still holding muscles — active or not — is refused: every muscle sits in a group, and the answer to "retire it anyway" is deactivating it.

Use case: `DeleteMuscleGroupUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such muscle group. · `422` Muscles still sit in it.

### `GET /api/admin/workouts/set-types`

🛡️ `admin` · **listSetTypes** · `AdminSetTypeController` (`App\Infrastructure\Controller\Training\Admin\AdminSetTypeController`)

Every set type for the back-office, active and retired alike, by name. Not paginated: reference data an administrator keeps in a handful of rows.

Use case: `ListSetTypesForAdminUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `isActive` | query | boolean | no |  |

**`200`** — Every set type by name; the optional isActive filter narrows it.

```json
[
    {
        "id": 1,
        "name": "Échauffement",
        "colour": "red",
        "isActive": false,
        "isDefaultType": false
    }
]
```

### `POST /api/admin/workouts/set-types`

🛡️ `admin` · **createSetType** · `AdminSetTypeController` (`App\Infrastructure\Controller\Training\Admin\AdminSetTypeController`)

Adding a set type, offered to new sets at once. Made the default, it takes the default from the type that had it: there is exactly one.

Use case: `CreateSetTypeUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | yes | max length 128 |
| `colour` | body | string (`red` \| `orange` \| `yellow` \| `green` \| `teal` \| `blue` \| `purple` \| `pink` \| `grey`) | yes |  |
| `isDefaultType` | body | boolean | no | Only ever set to true: the default moves by being given to another type.; default `false` |

**`201`** — Created, and active.

```json
{
    "id": 1,
    "name": "Échauffement",
    "colour": "red",
    "isActive": false,
    "isDefaultType": false
}
```

Errors: `422` Blank or already-used name, or unknown colour.

### `PUT /api/admin/workouts/set-types/{id}`

🛡️ `admin` · **updateSetType** · `AdminSetTypeController` (`App\Infrastructure\Controller\Training\Admin\AdminSetTypeController`)

Renaming or recolouring a set type, or making it the default. The sets already carrying it follow: they point at the row, not at a copy of its name. Becoming the default takes it from the type that had it; the default is never unset, only given away. Switching whether it counts for personal bests rebuilds the records of every set carrying it.

Use case: `UpdateSetTypeUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | yes | max length 128 |
| `colour` | body | string (`red` \| `orange` \| `yellow` \| `green` \| `teal` \| `blue` \| `purple` \| `pink` \| `grey`) | yes |  |
| `isDefaultType` | body | boolean | no | Only ever set to true: the default moves by being given to another type.; default `false` |

**`200`** — Updated.

```json
{
    "id": 1,
    "name": "Échauffement",
    "colour": "red",
    "isActive": false,
    "isDefaultType": false
}
```

Errors: `404` No such set type. · `422` Blank or already-used name, unknown colour, the default unset, or given to a retired type.

### `POST /api/admin/workouts/set-types/{id}/deactivate`

🛡️ `admin` · **deactivateSetType** · `AdminSetTypeController` (`App\Infrastructure\Controller\Training\Admin\AdminSetTypeController`)

Retiring a set type. It stops being offered to new sets; the sets already carrying it keep it. The default is refused: a set logged without a type would have nothing to take.

Use case: `DeactivateSetTypeUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — No longer offered to new sets.

```json
{
    "id": 1,
    "name": "Échauffement",
    "colour": "red",
    "isActive": false,
    "isDefaultType": false
}
```

Errors: `404` No such set type. · `422` It is the default set type.

### `POST /api/admin/workouts/set-types/{id}/activate`

🛡️ `admin` · **activateSetType** · `AdminSetTypeController` (`App\Infrastructure\Controller\Training\Admin\AdminSetTypeController`)

Offering a retired set type to new sets again.

Use case: `ActivateSetTypeUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — Offered to new sets again.

```json
{
    "id": 1,
    "name": "Échauffement",
    "colour": "red",
    "isActive": false,
    "isDefaultType": false
}
```

Errors: `404` No such set type.

### `DELETE /api/admin/workouts/set-types/{id}`

🛡️ `admin` · **deleteSetType** · `AdminSetTypeController` (`App\Infrastructure\Controller\Training\Admin\AdminSetTypeController`)

Deleting a set type no logged set carries. One a set carries is refused — anyone's set: deactivating is the way to retire it. The default is refused too: it is given to another type first.

Use case: `DeleteSetTypeUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted.

No body.

Errors: `404` No such set type. · `422` A logged set carries it, or it is the default set type.

### `GET /api/me/routines`

👤 `user` · **listRoutines** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

The caller's routines, by name. Not paginated: a person keeps a handful.

Use case: `ListRoutinesUseCase`.

No parameter.

**`200`** — The routines of the account, by name. Not paginated.

```json
[
    {
        "id": 1,
        "name": "Push day",
        "movementCount": 2
    }
]
```

### `POST /api/me/routines`

👤 `user` · **createRoutine** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

A new routine of the caller's, empty, named: its blocks, movements and sets are added on its page.

Use case: `CreateRoutineUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | no | max length 100, default `""` |

**`201`** — Created, empty.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `422` No name, or one too long.

### `GET /api/me/routines/{id}`

👤 `user` · **getRoutine** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

One of the caller's routines, whole, each set with the load it would give today.

Use case: `GetRoutineUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The routine, whole, each set with the load it would give today.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account.

### `PUT /api/me/routines/{id}`

👤 `user` · **updateRoutine** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Renaming one of the caller's routines. The workouts it started keep their own name.

Use case: `UpdateRoutineUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | no | max length 100, default `""` |

**`200`** — The routine, renamed.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account. · `422` No name, or one too long.

### `DELETE /api/me/routines/{id}`

👤 `user` · **deleteRoutine** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Deleting one of the caller's routines, with all it holds. The workouts it started stay.

Use case: `DeleteRoutineUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted; the workouts it started stay.

No body.

Errors: `404` No such routine on this account.

### `POST /api/me/routines/{id}/copy`

👤 `user` · **copyRoutine** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

A new routine of the caller's, « Copie de … », holding everything one of their routines holds.

Use case: `CopyRoutineUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`201`** — A new routine, « Copie de … », holding everything that one holds.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account.

### `POST /api/me/routines/{id}/start`

👤 `user` · **startWorkoutFromRoutine** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Starting a workout now, laid out like one of the caller's routines, each load worked out from their estimated 1RMs of the day. Refused while a workout is in progress, and for a routine that would give no set.

Use case: `StartWorkoutFromRoutineUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`201`** — A workout started now, laid out like the routine, each load worked out from the estimated 1RMs of the day; with the movements left out because no longer offered.

```json
{
    "workout": {
        "id": 1,
        "name": "Push day",
        "note": "Felt strong today.",
        "feeling": 4,
        "startedAt": "2026-12-13T09:30:00+01:00",
        "finishedAt": "2026-12-13T09:30:00+01:00",
        "isInProgress": false,
        "isFrozen": false,
        "routineId": 1,
        "blocks": [
            {
                "id": 1,
                "exercises": [
                    null
                ]
            }
        ]
    },
    "skippedMovements": [
        "Développé couché"
    ]
}
```

Errors: `404` No such routine on this account. · `422` A workout is in progress, or the routine gives no set.

### `POST /api/me/routines/{id}/blocks`

👤 `user` · **addRoutineBlock** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Adding a block at the end of a routine: one movement, or a superset in the order given. Each movement must be offered now and fit a routine.

Use case: `AddRoutineBlockUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `exercises` | body | list<AddRoutineBlockExerciseDataInput> | no |  |
| `exercises[].movementId` | body | integer | yes |  |
| `exercises[].restInSeconds` | body | integer | no | nullable, min 1, max 3600 |

**`201`** — The routine, with the block added at the end.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account. · `422` No movement, too many, duplicated, one not offered, or one tracking a duration or a distance.

### `PUT /api/me/routines/{id}/blocks/order`

👤 `user` · **reorderRoutineBlocks** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Putting a routine's blocks in a new order: every block, each once.

Use case: `ReorderRoutineBlocksUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `blockIds` | body | list<integer> | no |  |

**`200`** — The routine, its blocks in the new order.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account. · `422` The list is not exactly the routine's blocks.

### `DELETE /api/me/routines/{id}/blocks/{blockId}`

👤 `user` · **deleteRoutineBlock** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Removing a block from a routine, with its movements and their sets.

Use case: `DeleteRoutineBlockUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `blockId` | path | integer | yes |  |

**`200`** — The routine, without the block.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account, or nothing with that id in it.

### `POST /api/me/routines/{id}/blocks/{blockId}/exercises`

👤 `user` · **addRoutineExercise** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Adding a movement to a block of a routine, after the ones already there — which is how a block becomes a superset. The movement must be offered now and fit a routine.

Use case: `AddRoutineExerciseUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `blockId` | path | integer | yes |  |
| `movementId` | body | integer | yes |  |
| `restInSeconds` | body | integer | no | nullable, min 1, max 3600 |

**`201`** — The routine, the movement added at the end of the block.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account, or nothing with that id in it. · `422` The movement is not offered, or tracks a duration or a distance.

### `PUT /api/me/routines/{id}/exercises/{exerciseId}`

👤 `user` · **updateRoutineExercise** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

The note and the rest of a movement of a routine, handed to the workouts it starts.

Use case: `UpdateRoutineExerciseUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `exerciseId` | path | integer | yes |  |
| `note` | body | string | no | nullable, max length 5000 |
| `restInSeconds` | body | integer | no | nullable, min 1, max 3600 |

**`200`** — The routine, with the note and the rest.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account, or nothing with that id in it. · `422` Note too long, or a rest out of bounds.

### `DELETE /api/me/routines/{id}/exercises/{exerciseId}`

👤 `user` · **deleteRoutineExercise** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Removing a movement from a routine, with its sets. A block never stays empty: its last movement takes it along.

Use case: `DeleteRoutineExerciseUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `exerciseId` | path | integer | yes |  |

**`200`** — The routine, without the movement — nor its block, when it was the last of it.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account, or nothing with that id in it.

### `POST /api/me/routines/{id}/exercises/{exerciseId}/sets`

👤 `user` · **addRoutineSet** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Prescribing a set on a movement of a routine, after the ones already there.

Use case: `AddRoutineSetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `exerciseId` | path | integer | yes |  |
| `reps` | body | integer | no | nullable, min 1, max 10000 |
| `percentageOfOneRepMax` | body | number | no | nullable, min 1, max 100 |

**`201`** — The routine, with the set added after the movement's others.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account, or nothing with that id in it. · `422` Reps or a share missing, a share on a movement without a load, or a value out of bounds.

### `PUT /api/me/routines/{id}/sets/{setId}`

👤 `user` · **updateRoutineSet** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Correcting a prescribed set: its targets, replaced whole.

Use case: `UpdateRoutineSetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `setId` | path | integer | yes |  |
| `reps` | body | integer | no | nullable, min 1, max 10000 |
| `percentageOfOneRepMax` | body | number | no | nullable, min 1, max 100 |

**`200`** — The routine, with the set corrected.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account, or nothing with that id in it. · `422` Reps or a share missing, a share on a movement without a load, or a value out of bounds.

### `DELETE /api/me/routines/{id}/sets/{setId}`

👤 `user` · **deleteRoutineSet** · `RoutineController` (`App\Infrastructure\Controller\Training\RoutineController`)

Removing a prescribed set. A movement may stay without any: it is filled in later.

Use case: `DeleteRoutineSetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `setId` | path | integer | yes |  |

**`200`** — The routine, without the set.

```json
{
    "id": 1,
    "name": "Push day",
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such routine on this account, or nothing with that id in it.

### `GET /api/me/workouts`

👤 `user` · **listWorkouts** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

The workout history: finished workouts only, the latest started first, a page at a time, each with its summary as it stands. The one in progress is not history yet.

Use case: `ListWorkoutsUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `page` | query | integer | no |  |
| `perPage` | query | integer | no |  |

**`200`** — Finished workouts, the latest started first, in the paginated envelope: items (summaries), total, page, perPage.

```json
{
    "items": [
        {
            "id": 1,
            "name": "Push day",
            "feeling": 4,
            "startedAt": "2026-12-13T09:30:00+01:00",
            "finishedAt": "2026-12-13T09:30:00+01:00",
            "movementNames": [
                "Développé couché"
            ],
            "setCount": 2,
            "volumeInKilograms": 72.5,
            "durationInSeconds": 3600,
            "distanceInMetres": 5000,
            "personalBestCount": 2
        }
    ],
    "total": 12,
    "page": 1,
    "perPage": 20
}
```

Errors: `422` Invalid page or perPage.

### `POST /api/me/workouts`

👤 `user` · **startWorkout** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Starting a workout, now and empty. Refused while another one is in progress: that one is finished or abandoned first.

Use case: `StartWorkoutUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `name` | body | string | no | Blank means none.; nullable, max length 128 |

**`201`** — Started now, empty.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `422` Another workout is in progress, or the name is too long.

### `POST /api/me/workouts/{id}/copy`

👤 `user` · **copyWorkout** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Starting a workout now, laid out like a past one: its blocks, movements and sets, the sets still to do. Refused while a workout is in progress — which also covers copying that very one: only a finished workout can be done again.

Use case: `CopyWorkoutUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`201`** — Started now, laid out like that workout, its sets still to do; with the movements left out because no longer offered.

```json
{
    "workout": {
        "id": 1,
        "name": "Push day",
        "note": "Felt strong today.",
        "feeling": 4,
        "startedAt": "2026-12-13T09:30:00+01:00",
        "finishedAt": "2026-12-13T09:30:00+01:00",
        "isInProgress": false,
        "isFrozen": false,
        "routineId": 1,
        "blocks": [
            {
                "id": 1,
                "exercises": [
                    null
                ]
            }
        ]
    },
    "skippedMovements": [
        "Développé couché"
    ]
}
```

Errors: `404` No such workout on this account. · `422` A workout is in progress.

### `GET /api/me/workouts/current`

👤 `user` · **getCurrentWorkout** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

The workout in progress, whole, or null when there is none.

Use case: `GetCurrentWorkoutUseCase`.

No parameter.

**`200`** — The workout in progress, whole.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

### `GET /api/workouts/movements`

👤 `user` · **listWorkoutMovements** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

The movements a workout may take on now, by name: active, in an active family. Not paginated: the picker searches and filters them by family, muscle and equipment on its own.

Use case: `ListWorkoutMovementsUseCase`.

No parameter.

**`200`** — The movements a workout may take on now, by name.

```json
[
    {
        "id": 1,
        "name": "Développé couché",
        "description": "Something she would not buy herself.",
        "videoUrl": "https://www.youtube.com/watch?v=…",
        "movementFamilyId": 1,
        "movementFamilyName": "Développé",
        "movementFamilyIsActive": false,
        "primaryMuscle": {
            "id": 1,
            "name": "Grand pectoral",
            "isActive": false,
            "muscleGroupId": 1,
            "muscleGroupName": "Pectoraux",
            "muscleGroupIsActive": false
        },
        "secondaryMuscles": [
            {
                "id": 1,
                "name": "Grand pectoral",
                "isActive": false,
                "muscleGroupId": 1,
                "muscleGroupName": "Pectoraux",
                "muscleGroupIsActive": false
            }
        ],
        "equipments": [
            {
                "id": 1,
                "name": "Barre olympique",
                "hasWeight": false,
                "hasDistance": false,
                "isActive": false
            }
        ],
        "tracksReps": false,
        "tracksWeight": false,
        "tracksDuration": false,
        "tracksDistance": false,
        "isUnilateral": false,
        "primaryStat": "strength",
        "secondaryStats": [
            "endurance"
        ],
        "experienceBase": 1,
        "isActive": false
    }
]
```

### `GET /api/workouts/set-types`

👤 `user` · **listWorkoutSetTypes** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

The set types a set may take on now, by name.

Use case: `ListWorkoutSetTypesUseCase`.

No parameter.

**`200`** — The set types a set may take on now, by name.

```json
[
    {
        "id": 1,
        "name": "Échauffement",
        "colour": "red",
        "isActive": false,
        "isDefaultType": false
    }
]
```

### `GET /api/me/workouts/{id}`

👤 `user` · **getWorkout** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

One of the owner's workouts, whole — in progress or finished.

Use case: `GetWorkoutUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The workout, whole.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it.

### `PUT /api/me/workouts/{id}`

👤 `user` · **updateWorkout** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Naming a workout, noting it, saying how it felt — during it or after. When it started and finished is never rewritten.

Use case: `UpdateWorkoutUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `name` | body | string | no | Blank means none.; nullable, max length 128 |
| `note` | body | string | no | Blank means none.; nullable, max length 5000 |
| `feeling` | body | integer | no | nullable, min 1, max 5 |

**`200`** — Updated; every field is replaced.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` Name or note too long, or feeling out of 1–5. Or the workout is frozen: finished before today (`workout_frozen`).

### `POST /api/me/workouts/{id}/finish`

👤 `user` · **finishWorkout** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Finishing the workout in progress, now. A workout without a single set is refused — abandoning it is the way out — and so is one with a set not ticked as done. The habits fed by the workout tracker hear of it.

Use case: `FinishWorkoutUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — Finished now; one already finished is returned as it is.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` The workout has no set, or a set not ticked as done.

### `DELETE /api/me/workouts/{id}`

👤 `user` · **deleteWorkout** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Deleting a workout, with everything logged in it. For the one in progress this is abandoning it; for a finished one, the habits fed by the workout tracker recount its day.

Use case: `DeleteWorkoutUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`204`** — Deleted — abandoned, for the one in progress.

No body.

Errors: `404` No such workout on this account, or nothing with that id in it.

### `GET /api/me/workouts/personal-bests`

👤 `user` · **listPersonalBests** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

An account's records: those of whole workouts first, then every movement on offer with its own, or none yet — and a movement retired since, as long as it holds some. Each record comes with its progression.

Use case: `ListPersonalBestsUseCase`.

No parameter.

**`200`** — The account's records: those of whole workouts, then movement by movement, each with its progression.

```json
{
    "sessions": [
        {
            "kind": "max_weight",
            "tier": 72.5,
            "current": {
                "id": 1,
                "kind": "max_weight",
                "tier": 72.5,
                "value": 72.5,
                "movementId": 1,
                "movementName": "Développé couché",
                "workoutId": 1,
                "setId": 1,
                "achievedAt": "2026-12-13T09:30:00+01:00"
            },
            "progression": [
                {
                    "id": 1,
                    "kind": "max_weight",
                    "tier": 72.5,
                    "value": 72.5,
                    "movementId": 1,
                    "movementName": "Développé couché",
                    "workoutId": 1,
                    "setId": 1,
                    "achievedAt": "2026-12-13T09:30:00+01:00"
                }
            ]
        }
    ],
    "movements": [
        {
            "movementId": 1,
            "movementName": "Développé couché",
            "movementFamilyId": 1,
            "movementFamilyName": "Développé",
            "isOffered": false,
            "records": [
                {
                    "kind": "max_weight",
                    "tier": 72.5,
                    "current": null,
                    "progression": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

### `GET /api/me/workouts/{id}/stats`

👤 `user` · **getWorkoutStats** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

What one of the owner's workouts amounts to: sets, load, time, distance, and the muscles it fell on. Read on the screen that closes a workout, and on a finished one's page.

Use case: `GetWorkoutStatsUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — What it amounts to: sets, load, time, distance, the share of each muscle, and the personal bests it beat.

```json
{
    "workoutId": 1,
    "setCount": 2,
    "volumeInKilograms": 72.5,
    "durationInSeconds": 3600,
    "distanceInMetres": 5000,
    "muscles": [
        {
            "muscleId": 1,
            "muscleName": "Grand pectoral",
            "setShare": 72.5,
            "percentage": 72.5
        }
    ],
    "personalBests": [
        {
            "id": 1,
            "kind": "max_weight",
            "tier": 72.5,
            "value": 72.5,
            "movementId": 1,
            "movementName": "Développé couché",
            "workoutId": 1,
            "setId": 1,
            "achievedAt": "2026-12-13T09:30:00+01:00"
        }
    ]
}
```

Errors: `404` No such workout on this account.

### `GET /api/me/workouts/{id}/previous-performances`

👤 `user` · **listWorkoutPreviousPerformances** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

What each movement of a workout gave the last time it was done: for each, the sets of the latest finished workout started before this one in which it came. A movement never done before is absent. Read on a past workout, it answers what came before that one.

Use case: `ListWorkoutPreviousPerformancesUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — For each movement done before, its sets the last time.

```json
[
    {
        "movementId": 1,
        "workoutId": 1,
        "startedAt": "2026-12-13T09:30:00+01:00",
        "sets": [
            {
                "id": 1,
                "setType": {
                    "id": 1,
                    "name": "Échauffement",
                    "colour": "red",
                    "isActive": false,
                    "isDefaultType": false
                },
                "reps": 10,
                "weightInKilograms": 72.5,
                "durationInSeconds": 3600,
                "distanceInMetres": 5000,
                "rpe": 72.5,
                "isComplete": false,
                "personalBests": [
                    null
                ]
            }
        ]
    }
]
```

Errors: `404` No such workout on this account, or nothing with that id in it.

### `POST /api/me/workouts/{id}/blocks`

👤 `user` · **addWorkoutBlock** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Adding a block at the end of a workout: one movement, or several back to back — a superset, in the order given, each with its own rest. Each must be offered now.

Use case: `AddWorkoutBlockUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `exercises` | body | list<AddWorkoutBlockExerciseDataInput> | no |  |
| `exercises[].movementId` | body | integer | yes |  |
| `exercises[].restInSeconds` | body | integer | no | nullable, min 1, max 3600 |

**`201`** — The workout, with the block added at the end.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` No movement, too many, duplicated, or one not offered. Or the workout is frozen: finished before today (`workout_frozen`).

### `PUT /api/me/workouts/{id}/blocks/order`

👤 `user` · **reorderWorkoutBlocks** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Putting a workout's blocks in a new order. The list names every block, each once.

Use case: `ReorderWorkoutBlocksUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `blockIds` | body | list<integer> | no |  |

**`200`** — The workout, its blocks in the new order.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` The list is not exactly the workout's blocks. Or the workout is frozen: finished before today (`workout_frozen`).

### `DELETE /api/me/workouts/{id}/blocks/{blockId}`

👤 `user` · **deleteWorkoutBlock** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Removing a block from a workout — the movement, or every movement of the superset, with their sets.

Use case: `DeleteWorkoutBlockUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `blockId` | path | integer | yes |  |

**`200`** — The workout, without the block.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` The workout is frozen: finished before today (`workout_frozen`).

### `POST /api/me/workouts/{id}/blocks/{blockId}/exercises`

👤 `user` · **addWorkoutExercise** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Adding a movement to a block, after the ones already there — which is how a block becomes a superset. The movement must be offered now.

Use case: `AddWorkoutExerciseUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `blockId` | path | integer | yes |  |
| `movementId` | body | integer | yes |  |
| `restInSeconds` | body | integer | no | nullable, min 1, max 3600 |

**`201`** — The workout, the movement added at the end of the block.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` The movement is not offered. Or the workout is frozen: finished before today (`workout_frozen`).

### `PUT /api/me/workouts/{id}/exercises/{exerciseId}`

👤 `user` · **updateWorkoutExercise** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

The note on a movement as done in one workout, and the rest planned after each of its sets.

Use case: `UpdateWorkoutExerciseUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `exerciseId` | path | integer | yes |  |
| `note` | body | string | no | Blank means none.; nullable, max length 5000 |
| `restInSeconds` | body | integer | no | nullable, min 1, max 3600 |

**`200`** — The workout, with the note.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` Note too long. Or the workout is frozen: finished before today (`workout_frozen`).

### `DELETE /api/me/workouts/{id}/exercises/{exerciseId}`

👤 `user` · **deleteWorkoutExercise** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Removing a movement from a workout, with its sets. A block never stays empty: removing its last movement removes it too.

Use case: `DeleteWorkoutExerciseUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `exerciseId` | path | integer | yes |  |

**`200`** — The workout, without the movement — and without its block, if it was the last one in it.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` The workout is frozen: finished before today (`workout_frozen`).

### `POST /api/me/workouts/{id}/exercises/{exerciseId}/sets`

👤 `user` · **addWorkoutSet** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Logging a set on a movement of a workout, after the ones already there — in progress or finished: a forgotten set can be added afterwards. During the workout a set is logged before it is done, and ticked once it is. Added to a finished workout, it was done already: it comes ticked.

Use case: `AddWorkoutSetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `exerciseId` | path | integer | yes |  |
| `reps` | body | integer | no | nullable, min 1, max 10000 |
| `weightInKilograms` | body | number | no | nullable, min 0, max 1000 |
| `durationInSeconds` | body | integer | no | nullable, min 1, max 86400 |
| `distanceInMetres` | body | integer | no | nullable, min 1, max 1000000 |
| `rpe` | body | number | no | nullable, min 1, max 10 |
| `setTypeId` | body | integer | no | nullable |

**`201`** — The workout, with the set added.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` A measure missing or not tracked, out of bounds, or a set type unknown or retired. Or the workout is frozen: finished before today (`workout_frozen`).

### `PUT /api/me/workouts/{id}/sets/{setId}`

👤 `user` · **updateWorkoutSet** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Correcting a set, during the workout or after. A set type retired since may stay on it.

Use case: `UpdateWorkoutSetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `setId` | path | integer | yes |  |
| `reps` | body | integer | no | nullable, min 1, max 10000 |
| `weightInKilograms` | body | number | no | nullable, min 0, max 1000 |
| `durationInSeconds` | body | integer | no | nullable, min 1, max 86400 |
| `distanceInMetres` | body | integer | no | nullable, min 1, max 1000000 |
| `rpe` | body | number | no | nullable, min 1, max 10 |
| `setTypeId` | body | integer | no | nullable |

**`200`** — The workout, with the set corrected.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` A measure missing or not tracked, out of bounds, or a set type unknown or retired. Or the workout is frozen: finished before today (`workout_frozen`).

### `DELETE /api/me/workouts/{id}/sets/{setId}`

👤 `user` · **deleteWorkoutSet** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Removing a set. The movement stays in the workout, even with no set left.

Use case: `DeleteWorkoutSetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `setId` | path | integer | yes |  |

**`200`** — The workout, without the set.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` The workout is frozen: finished before today (`workout_frozen`).

### `POST /api/me/workouts/{id}/sets/{setId}/complete`

👤 `user` · **completeWorkoutSet** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Ticking a set of the workout in progress as done. Idempotent: a set already ticked stays so. Once the workout is finished there is nothing to tick — every set in it was done.

Use case: `CompleteWorkoutSetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `setId` | path | integer | yes |  |

**`200`** — The workout, the set ticked as done; one already ticked stays so.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` The workout is finished.

### `DELETE /api/me/workouts/{id}/sets/{setId}/complete`

👤 `user` · **uncompleteWorkoutSet** · `WorkoutController` (`App\Infrastructure\Controller\Training\WorkoutController`)

Unticking a set of the workout in progress — the undo of CompleteWorkoutSetUseCase, for the mis-tap. Idempotent: a set not ticked stays so. Refused once the workout is finished, which holds only sets that were done.

Use case: `UncompleteWorkoutSetUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `setId` | path | integer | yes |  |

**`200`** — The workout, the set no longer ticked; one not ticked stays so.

```json
{
    "id": 1,
    "name": "Push day",
    "note": "Felt strong today.",
    "feeling": 4,
    "startedAt": "2026-12-13T09:30:00+01:00",
    "finishedAt": "2026-12-13T09:30:00+01:00",
    "isInProgress": false,
    "isFrozen": false,
    "routineId": 1,
    "blocks": [
        {
            "id": 1,
            "exercises": [
                {
                    "id": 1,
                    "movement": null,
                    "note": "Felt strong today.",
                    "restInSeconds": 3600,
                    "sets": [
                        null
                    ]
                }
            ]
        }
    ]
}
```

Errors: `404` No such workout on this account, or nothing with that id in it. · `422` The workout is finished.

## User

### `POST /api/admin/auth/login`

🌐 `public` · **login** · `AdminSessionController` (`App\Infrastructure\Controller\User\Admin\AdminSessionController`)

Signing in: credentials in, a session out — for one audience, the front end asking.

Use case: `LoginUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `email` | body | string | yes |  |
| `password` | body | string | yes |  |

**`200`** — Signed in. The refresh token is returned as an httpOnly cookie, not in the body.

```json
{
    "accessToken": "eyJhbGciOiJIUzI1NiJ9…",
    "expiresIn": 900,
    "tokenType": "Bearer",
    "refreshToken": "eyJhbGciOiJIUzI1NiJ9…",
    "refreshTokenExpiresAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `401` Invalid credentials. · `403` The account is deactivated, or is not an administrator (wrong_audience). · `422` Invalid payload.

### `POST /api/admin/auth/refresh`

🌐 `public` · **refreshSession** · `AdminSessionController` (`App\Infrastructure\Controller\User\Admin\AdminSessionController`)

Renewing a session silently: the presented refresh token is spent and replaced.

Use case: `RefreshSessionUseCase`.

No parameter.

**`200`** — Session renewed. The previous refresh token is spent and replaced.

```json
{
    "accessToken": "eyJhbGciOiJIUzI1NiJ9…",
    "expiresIn": 900,
    "tokenType": "Bearer",
    "refreshToken": "eyJhbGciOiJIUzI1NiJ9…",
    "refreshTokenExpiresAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `401` Missing, unknown, expired or already spent refresh token. · `403` The account is deactivated, or is not an administrator (wrong_audience).

### `POST /api/admin/auth/logout`

🌐 `public` · **logout** · `AdminSessionController` (`App\Infrastructure\Controller\User\Admin\AdminSessionController`)

Signing out, everywhere: every live session of the account goes down, not just the one the request came with. Signing out is what someone does when they suspect they should, so it errs on the side of dropping too much. Idempotent on purpose: an unknown token is not an error, the caller wanted the sessions gone and they are gone.

Use case: `LogoutUseCase`.

No parameter.

**`204`** — Signed out of every device of the account. Idempotent. The website session, if any, is untouched.

No body.

### `GET /api/admin/users/{id}/comments`

🛡️ `admin` · **listUserComments** · `AdminUserCommentController` (`App\Infrastructure\Controller\User\Admin\AdminUserCommentController`)

The note thread of that account, newest first.

Use case: `ListUserCommentsUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The note thread of that account, newest first.

```json
[
    {
        "id": 1,
        "body": "Asked for a password reset by mail.",
        "authorId": 1,
        "authorUsername": "admin",
        "createdAt": "2026-12-13T09:30:00+01:00"
    }
]
```

Errors: `404` No such account.

### `POST /api/admin/users/{id}/comments`

🛡️ `admin` · **createUserComment** · `AdminUserCommentController` (`App\Infrastructure\Controller\User\Admin\AdminUserCommentController`)

The note was added, attributed to the administrator who is signed in.

Use case: `CreateUserCommentUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |
| `body` | body | string | yes | max length 2000 |

**`201`** — The note was added, attributed to the administrator who is signed in.

```json
{
    "id": 1,
    "body": "Asked for a password reset by mail.",
    "authorId": 1,
    "authorUsername": "admin",
    "createdAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such account. · `422` Invalid payload.

### `GET /api/admin/users`

🛡️ `admin` · **listUsers** · `AdminUserController` (`App\Infrastructure\Controller\User\Admin\AdminUserController`)

A page of accounts, newest first.

Use case: `ListUsersUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `search` | query | string | no | Matched against the username and the e-mail. |
| `isActive` | query | boolean | no |  |
| `page` | query | integer | no | default `1` |
| `perPage` | query | integer | no | default `25` |

**`200`** — A page of accounts, newest first.

```json
{
    "items": [
        {
            "id": 1,
            "username": "alice",
            "email": "alice@example.com",
            "avatar": "https://…/avatar.png",
            "isActive": false,
            "role": "ROLE_USER",
            "lastSignedInAt": "2026-12-13T09:30:00+01:00",
            "createdAt": "2026-12-13T09:30:00+01:00",
            "updatedAt": "2026-12-13T09:30:00+01:00"
        }
    ],
    "total": 12,
    "page": 1,
    "perPage": 20
}
```

Errors: `403` Not an administrator.

### `GET /api/admin/users/{id}`

🛡️ `admin` · **getUserAccount** · `AdminUserController` (`App\Infrastructure\Controller\User\Admin\AdminUserController`)

The account.

Use case: `GetUserUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The account.

```json
{
    "id": 1,
    "username": "alice",
    "email": "alice@example.com",
    "avatar": "https://…/avatar.png",
    "isActive": false,
    "role": "ROLE_USER",
    "lastSignedInAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such account.

### `POST /api/admin/users/{id}/deactivate`

🛡️ `admin` · **deactivateUser** · `AdminUserController` (`App\Infrastructure\Controller\User\Admin\AdminUserController`)

Deactivating an account: sign-in is refused from now on, and the sessions it already has go down at once — an access token stays cryptographically valid for up to 15 minutes, so leaving the sessions alive would leave a deactivated person working. All the data is kept: an administrator can undo this.

Use case: `DeactivateUserUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The account is deactivated and its live sessions are dropped.

```json
{
    "id": 1,
    "username": "alice",
    "email": "alice@example.com",
    "avatar": "https://…/avatar.png",
    "isActive": false,
    "role": "ROLE_USER",
    "lastSignedInAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such account. · `422` An administrator cannot deactivate their own account.

### `POST /api/admin/users/{id}/activate`

🛡️ `admin` · **activateUser** · `AdminUserController` (`App\Infrastructure\Controller\User\Admin\AdminUserController`)

Reactivating an account. The person signs in again as before; the sessions dropped by the deactivation are not resurrected.

Use case: `ActivateUserUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `id` | path | integer | yes |  |

**`200`** — The account, reactivated.

```json
{
    "id": 1,
    "username": "alice",
    "email": "alice@example.com",
    "avatar": "https://…/avatar.png",
    "isActive": false,
    "role": "ROLE_USER",
    "lastSignedInAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `404` No such account.

### `POST /api/auth/login`

🌐 `public` · **login** · `SessionController` (`App\Infrastructure\Controller\User\SessionController`)

Signing in: credentials in, a session out — for one audience, the front end asking.

Use case: `LoginUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `email` | body | string | yes |  |
| `password` | body | string | yes |  |

**`200`** — Signed in. The refresh token is returned as an httpOnly cookie, not in the body.

```json
{
    "accessToken": "eyJhbGciOiJIUzI1NiJ9…",
    "expiresIn": 900,
    "tokenType": "Bearer",
    "refreshToken": "eyJhbGciOiJIUzI1NiJ9…",
    "refreshTokenExpiresAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `401` Invalid credentials. · `403` The account is deactivated, or is an administrator (wrong_audience). · `422` Invalid payload.

### `POST /api/auth/refresh`

🌐 `public` · **refreshSession** · `SessionController` (`App\Infrastructure\Controller\User\SessionController`)

Renewing a session silently: the presented refresh token is spent and replaced.

Use case: `RefreshSessionUseCase`.

No parameter.

**`200`** — Session renewed. The previous refresh token is spent and replaced.

```json
{
    "accessToken": "eyJhbGciOiJIUzI1NiJ9…",
    "expiresIn": 900,
    "tokenType": "Bearer",
    "refreshToken": "eyJhbGciOiJIUzI1NiJ9…",
    "refreshTokenExpiresAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `401` Missing, unknown, expired or already spent refresh token. · `403` The account is deactivated, or is an administrator (wrong_audience).

### `POST /api/auth/logout`

🌐 `public` · **logout** · `SessionController` (`App\Infrastructure\Controller\User\SessionController`)

Signing out, everywhere: every live session of the account goes down, not just the one the request came with. Signing out is what someone does when they suspect they should, so it errs on the side of dropping too much. Idempotent on purpose: an unknown token is not an error, the caller wanted the sessions gone and they are gone.

Use case: `LogoutUseCase`.

No parameter.

**`204`** — Signed out of every device of the account. Idempotent.

No body.

### `POST /api/auth/register`

🌐 `public` · **registerUser** · `UserController` (`App\Infrastructure\Controller\User\UserController`)

The account was created.

Use case: `RegisterUserUseCase`.

| Parameter | In | Type | Required | Description |
| --- | --- | --- | --- | --- |
| `username` | body | string | yes | min length 3, max length 32 |
| `email` | body | string | yes | max length 180 |
| `password` | body | string | yes | min length 8, max length 4096 |

**`201`** — The account was created.

```json
{
    "id": 1,
    "username": "alice",
    "email": "alice@example.com",
    "avatar": "https://…/avatar.png",
    "isActive": false,
    "role": "ROLE_USER",
    "lastSignedInAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `422` Invalid sign-up payload.

### `GET /api/me`

👤 `user` · 🛡️ `admin` · **getOwnAccount** · `UserController` (`App\Infrastructure\Controller\User\UserController`)

The account the access token belongs to.

Use case: `GetUserUseCase`.

No parameter.

**`200`** — The account the access token belongs to.

```json
{
    "id": 1,
    "username": "alice",
    "email": "alice@example.com",
    "avatar": "https://…/avatar.png",
    "isActive": false,
    "role": "ROLE_USER",
    "lastSignedInAt": "2026-12-13T09:30:00+01:00",
    "createdAt": "2026-12-13T09:30:00+01:00",
    "updatedAt": "2026-12-13T09:30:00+01:00"
}
```

Errors: `401` Missing or expired access token.
