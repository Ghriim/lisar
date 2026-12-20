import { request, setAccessToken } from './client'
import type {
    ArithmeticOverview,
    ArithmeticSession,
    Book,
    ReadingStatus,
    Shelf,
    UserBook,
    HabitPlanning,
    HabitPlanningEntry,
    HabitPlanningEntryPayload,
    Status,
    TaskPlanning,
    TaskPlanningEntry,
    TaskPlanningEntryPayload,
    TrainingPlanning,
    TrainingPlanningEntry,
    TrainingPlanningEntryPayload,
    Routine,
    RoutineSetPayload,
    RoutineSummary,
    Category,
    CreateTaskPayload,
    Habit,
    HabitSubscription,
    HabitSummary,
    HydrationDay,
    HydrationPreset,
    Page,
    PersonalBestBoard,
    Session,
    SetType,
    SleepNight,
    StepDay,
    Task,
    Todo,
    TodoStatus,
    UpdateTaskPayload,
    User,
    Weight,
    Workout,
    WorkoutBlockExercisePayload,
    WorkoutCopy,
    WorkoutDetailsPayload,
    WorkoutMovementChoice,
    WorkoutPreviousPerformance,
    WorkoutSetPayload,
    WorkoutStats,
    WorkoutSummary,
} from './types'

export async function signIn(email: string, password: string): Promise<Session> {
    const session = await request<Session>('/api/auth/login', {
        method: 'POST',
        body: { email, password },
        skipRefresh: true,
    })

    setAccessToken(session.accessToken)

    return session
}

export async function signOut(): Promise<void> {
    try {
        await request<void>('/api/auth/logout', { method: 'POST', skipRefresh: true })
    } finally {
        // Whatever the server answered, this tab is done with that token.
        setAccessToken(null)
    }
}

export function register(username: string, email: string, password: string): Promise<User> {
    return request<User>('/api/auth/register', {
        method: 'POST',
        body: { username, email, password },
        skipRefresh: true,
    })
}

export function fetchCurrentUser(): Promise<User> {
    return request<User>('/api/me')
}

/** One TODO's tasks — the account's default when none is named. */
export function fetchTasks(isDone: boolean, todoId: number | null = null): Promise<Task[]> {
    const todo = todoId === null ? '' : `&todoId=${todoId}`

    return request<Task[]>(`/api/me/tasks?isDone=${isDone ? 'true' : 'false'}${todo}`)
}

/** Across the active TODOs: due today or late, starred, and those due by today done today. */
export function fetchOverviewTasks(): Promise<Task[]> {
    return request<Task[]>('/api/me/tasks/overview')
}

export function favoriteTask(id: number): Promise<Task> {
    return request<Task>(`/api/me/tasks/${id}/favorite`, { method: 'POST' })
}

export function unfavoriteTask(id: number): Promise<Task> {
    return request<Task>(`/api/me/tasks/${id}/unfavorite`, { method: 'POST' })
}

/** The default first, then by title. Every TODO when no status is named. */
export function fetchTodos(status: TodoStatus | null = null): Promise<Todo[]> {
    return request<Todo[]>(status === null ? '/api/me/todos' : `/api/me/todos?status=${status}`)
}

export function createTodo(title: string): Promise<Todo> {
    return request<Todo>('/api/me/todos', { method: 'POST', body: { title } })
}

export function updateTodo(id: number, title: string): Promise<Todo> {
    return request<Todo>(`/api/me/todos/${id}`, { method: 'PUT', body: { title } })
}

/** Puts it away: its tasks show nowhere, and its planning entries are deleted. */
export function archiveTodo(id: number): Promise<Todo> {
    return request<Todo>(`/api/me/todos/${id}/archive`, { method: 'POST' })
}

export function reactivateTodo(id: number): Promise<Todo> {
    return request<Todo>(`/api/me/todos/${id}/reactivate`, { method: 'POST' })
}

/** Deletes it, its tasks and its planning entries with it. */
export function deleteTodo(id: number): Promise<void> {
    return request<void>(`/api/me/todos/${id}`, { method: 'DELETE' })
}

export function fetchTask(id: number): Promise<Task> {
    return request<Task>(`/api/me/tasks/${id}`)
}

export function createTask(payload: CreateTaskPayload): Promise<Task> {
    return request<Task>('/api/me/tasks', { method: 'POST', body: payload })
}

export function updateTask(id: number, payload: UpdateTaskPayload): Promise<Task> {
    return request<Task>(`/api/me/tasks/${id}`, { method: 'PUT', body: payload })
}

export function completeTask(id: number): Promise<Task> {
    return request<Task>(`/api/me/tasks/${id}/complete`, { method: 'POST' })
}

export function reopenTask(id: number): Promise<Task> {
    return request<Task>(`/api/me/tasks/${id}/reopen`, { method: 'POST' })
}

export function deleteTask(id: number): Promise<void> {
    return request<void>(`/api/me/tasks/${id}`, { method: 'DELETE' })
}

export function fetchCategories(): Promise<Category[]> {
    return request<Category[]>('/api/me/categories')
}

export function createCategory(label: string, stat: string): Promise<Category> {
    return request<Category>('/api/me/categories', { method: 'POST', body: { label, stat } })
}

export function updateCategory(id: number, label: string, stat: string): Promise<Category> {
    return request<Category>(`/api/me/categories/${id}`, { method: 'PUT', body: { label, stat } })
}

export function deleteCategory(id: number): Promise<void> {
    return request<void>(`/api/me/categories/${id}`, { method: 'DELETE' })
}

export function fetchHydrationToday(): Promise<HydrationDay> {
    return request<HydrationDay>('/api/me/hydration/today')
}

export function fetchHydrationPresets(): Promise<HydrationPreset[]> {
    return request<HydrationPreset[]>('/api/hydration/presets')
}

/** Every write answers with the whole day: one round trip refreshes the total and the goal. */
export function createHydrationEntry(volumeInMillilitres: number): Promise<HydrationDay> {
    return request<HydrationDay>('/api/me/hydration/entries', {
        method: 'POST',
        body: { volumeInMillilitres },
    })
}

export function updateHydrationEntry(id: number, volumeInMillilitres: number): Promise<HydrationDay> {
    return request<HydrationDay>(`/api/me/hydration/entries/${id}`, {
        method: 'PUT',
        body: { volumeInMillilitres },
    })
}

export function deleteHydrationEntry(id: number): Promise<HydrationDay> {
    return request<HydrationDay>(`/api/me/hydration/entries/${id}`, { method: 'DELETE' })
}

export function fetchLatestWeight(): Promise<Weight> {
    return request<Weight>('/api/me/weight/latest')
}

/**
 * A PUT on the day in progress: there is one weight per day, so recording twice writes the same
 * thing twice — which is what PUT means. No day is ever sent; the server knows which one it is.
 */
export function saveWeight(weightInKilograms: number): Promise<Weight> {
    return request<Weight>('/api/me/weight/today', {
        method: 'PUT',
        body: { weightInKilograms },
    })
}

export function fetchStepsToday(): Promise<StepDay> {
    return request<StepDay>('/api/me/steps/today')
}

/**
 * A PUT on the day in progress, like the weight: one count per day, and it is cumulative, so
 * recording twice writes the same thing twice — which is what PUT means. No day is ever sent; the
 * server knows which one it is.
 */
export function saveSteps(countInSteps: number): Promise<StepDay> {
    return request<StepDay>('/api/me/steps/today', {
        method: 'PUT',
        body: { countInSteps },
    })
}

export function fetchHabits(): Promise<HabitSummary[]> {
    return request<HabitSummary[]>('/api/me/habits')
}

/** The kept habits today asks for — planned today, or with no planning — each with its week. */
export function fetchTodayHabits(): Promise<Habit[]> {
    return request<Habit[]>('/api/me/habits/today')
}

/** Ticking a manual habit for today answers with that habit, its week refreshed. */
export function completeHabit(id: number): Promise<Habit> {
    return request<Habit>(`/api/me/habits/${id}/complete`, { method: 'POST' })
}

/** Un-ticking today — the undo of a mis-tap. Answers with the habit, its week refreshed. */
export function uncompleteHabit(id: number): Promise<Habit> {
    return request<Habit>(`/api/me/habits/${id}/complete`, { method: 'DELETE' })
}

export function fetchHabitSubscriptions(): Promise<HabitSubscription[]> {
    return request<HabitSubscription[]>('/api/me/habits/subscriptions')
}

export function subscribeHabit(id: number): Promise<HabitSubscription> {
    return request<HabitSubscription>(`/api/me/habits/subscriptions/${id}`, { method: 'POST' })
}

export function unsubscribeHabit(id: number): Promise<HabitSubscription> {
    return request<HabitSubscription>(`/api/me/habits/subscriptions/${id}`, { method: 'DELETE' })
}

export function fetchSleepToday(): Promise<SleepNight> {
    return request<SleepNight>('/api/me/sleep/today')
}

/**
 * A PUT on the day in progress, like the weight: one night per day, so noting it twice writes
 * the same thing twice. No date is ever sent — two times of day say the whole night, and the
 * server works out which day each one falls on.
 */
export function saveSleepNight(
    bedtime: string,
    wakeUpTime: string,
    moodRating: number | null,
): Promise<SleepNight> {
    return request<SleepNight>('/api/me/sleep/today', {
        method: 'PUT',
        body: { bedtime, wakeUpTime, moodRating },
    })
}

/** Finished workouts only, the latest first: the one in progress joins the history when it ends. */
export function fetchWorkouts(page: number): Promise<Page<WorkoutSummary>> {
    return request<Page<WorkoutSummary>>(`/api/me/workouts?page=${page}`)
}

/** The workout in progress, or null: the API answers 204 when there is none. */
export async function fetchCurrentWorkout(): Promise<Workout | null> {
    return (await request<Workout | undefined>('/api/me/workouts/current')) ?? null
}

export function fetchWorkout(id: number): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}`)
}

export function fetchWorkoutPreviousPerformances(id: number): Promise<WorkoutPreviousPerformance[]> {
    return request<WorkoutPreviousPerformance[]>(`/api/me/workouts/${id}/previous-performances`)
}

export function fetchPersonalBests(): Promise<PersonalBestBoard> {
    return request<PersonalBestBoard>('/api/me/workouts/personal-bests')
}

export function fetchWorkoutStats(id: number): Promise<WorkoutStats> {
    return request<WorkoutStats>(`/api/me/workouts/${id}/stats`)
}

export function fetchWorkoutMovements(): Promise<WorkoutMovementChoice[]> {
    return request<WorkoutMovementChoice[]>('/api/workouts/movements')
}

export function fetchWorkoutSetTypes(): Promise<SetType[]> {
    return request<SetType[]>('/api/workouts/set-types')
}

/*
 * Every write inside a workout — its details, a block, a movement, a set — answers the whole
 * workout, so the screen redraws from one response.
 */

export function startWorkout(name: string | null): Promise<Workout> {
    return request<Workout>('/api/me/workouts', { method: 'POST', body: { name } })
}

/** A new workout, now, laid out like a finished one: its sets come back still to do. */
export function copyWorkout(id: number): Promise<WorkoutCopy> {
    return request<WorkoutCopy>(`/api/me/workouts/${id}/copy`, { method: 'POST' })
}

export function updateWorkout(id: number, payload: WorkoutDetailsPayload): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}`, { method: 'PUT', body: payload })
}

export function finishWorkout(id: number): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/finish`, { method: 'POST' })
}

/** Abandons the one in progress; deletes a finished one. Everything logged in it goes too. */
export function deleteWorkout(id: number): Promise<void> {
    return request<void>(`/api/me/workouts/${id}`, { method: 'DELETE' })
}

/** Several movements make a superset, in the order given, each with its own rest. */
export function addWorkoutBlock(id: number, exercises: WorkoutBlockExercisePayload[]): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/blocks`, { method: 'POST', body: { exercises } })
}

export function reorderWorkoutBlocks(id: number, blockIds: number[]): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/blocks/order`, { method: 'PUT', body: { blockIds } })
}

export function deleteWorkoutBlock(id: number, blockId: number): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/blocks/${blockId}`, { method: 'DELETE' })
}

export function addWorkoutExercise(id: number, blockId: number, exercise: WorkoutBlockExercisePayload): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/blocks/${blockId}/exercises`, { method: 'POST', body: exercise })
}

/** Both fields, every time: one left null is cleared. */
export function updateWorkoutExercise(
    id: number,
    exerciseId: number,
    payload: { note: string | null; restInSeconds: number | null },
): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/exercises/${exerciseId}`, { method: 'PUT', body: payload })
}

/** Removing a block's last movement removes the block too. */
export function deleteWorkoutExercise(id: number, exerciseId: number): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/exercises/${exerciseId}`, { method: 'DELETE' })
}

export function addWorkoutSet(id: number, exerciseId: number, payload: WorkoutSetPayload): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/exercises/${exerciseId}/sets`, { method: 'POST', body: payload })
}

export function updateWorkoutSet(id: number, setId: number, payload: WorkoutSetPayload): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/sets/${setId}`, { method: 'PUT', body: payload })
}

/** Ticks a set of the workout in progress as done. Refused once the workout is finished. */
export function completeWorkoutSet(id: number, setId: number): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/sets/${setId}/complete`, { method: 'POST' })
}

/** Unticks it — the undo of a mis-tap. Refused once the workout is finished. */
export function uncompleteWorkoutSet(id: number, setId: number): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/sets/${setId}/complete`, { method: 'DELETE' })
}

export function deleteWorkoutSet(id: number, setId: number): Promise<Workout> {
    return request<Workout>(`/api/me/workouts/${id}/sets/${setId}`, { method: 'DELETE' })
}

/*
 * Routines. Every write inside one — its name, a block, a movement, a set — answers the whole
 * routine, each set with the load it would give today.
 */

export function fetchRoutines(): Promise<RoutineSummary[]> {
    return request<RoutineSummary[]>('/api/me/routines')
}

export function fetchRoutine(id: number): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}`)
}

export function createRoutine(name: string): Promise<Routine> {
    return request<Routine>('/api/me/routines', { method: 'POST', body: { name } })
}

export function updateRoutine(id: number, name: string): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}`, { method: 'PUT', body: { name } })
}

/** The workouts it started stay, without their link to it. */
export function deleteRoutine(id: number): Promise<void> {
    return request<void>(`/api/me/routines/${id}`, { method: 'DELETE' })
}

/** A new routine, « Copie de … », holding everything that one holds. */
export function copyRoutine(id: number): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/copy`, { method: 'POST' })
}

/** A new workout, now, laid out like the routine, each load worked out from the day's 1RMs. */
export function startWorkoutFromRoutine(id: number): Promise<WorkoutCopy> {
    return request<WorkoutCopy>(`/api/me/routines/${id}/start`, { method: 'POST' })
}

export function addRoutineBlock(id: number, exercises: WorkoutBlockExercisePayload[]): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/blocks`, { method: 'POST', body: { exercises } })
}

export function reorderRoutineBlocks(id: number, blockIds: number[]): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/blocks/order`, { method: 'PUT', body: { blockIds } })
}

export function deleteRoutineBlock(id: number, blockId: number): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/blocks/${blockId}`, { method: 'DELETE' })
}

export function addRoutineExercise(id: number, blockId: number, exercise: WorkoutBlockExercisePayload): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/blocks/${blockId}/exercises`, { method: 'POST', body: exercise })
}

export function updateRoutineExercise(
    id: number,
    exerciseId: number,
    payload: { note: string | null; restInSeconds: number | null },
): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/exercises/${exerciseId}`, { method: 'PUT', body: payload })
}

export function deleteRoutineExercise(id: number, exerciseId: number): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/exercises/${exerciseId}`, { method: 'DELETE' })
}

export function addRoutineSet(id: number, exerciseId: number, payload: RoutineSetPayload): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/exercises/${exerciseId}/sets`, { method: 'POST', body: payload })
}

export function updateRoutineSet(id: number, setId: number, payload: RoutineSetPayload): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/sets/${setId}`, { method: 'PUT', body: payload })
}

export function deleteRoutineSet(id: number, setId: number): Promise<Routine> {
    return request<Routine>(`/api/me/routines/${id}/sets/${setId}`, { method: 'DELETE' })
}

/** The training entries, and the slots they give over those days, both included: six weeks at most. */
export function fetchTrainingPlanningEntries(from: string, to: string): Promise<TrainingPlanning> {
    return request<TrainingPlanning>(`/api/me/planning/trainings?from=${from}&to=${to}`)
}

export function createTrainingPlanningEntry(payload: TrainingPlanningEntryPayload): Promise<TrainingPlanningEntry> {
    return request<TrainingPlanningEntry>('/api/me/planning/trainings', { method: 'POST', body: payload })
}

/** Replaces it whole: the dates to come follow it. */
export function updateTrainingPlanningEntry(id: number, payload: TrainingPlanningEntryPayload): Promise<TrainingPlanningEntry> {
    return request<TrainingPlanningEntry>(`/api/me/planning/trainings/${id}`, { method: 'PUT', body: payload })
}

export function deleteTrainingPlanningEntry(id: number): Promise<void> {
    return request<void>(`/api/me/planning/trainings/${id}`, { method: 'DELETE' })
}

/** The habit entries, the dates they give over those days, and the days kept unplanned: six weeks at most. */
export function fetchHabitPlanningEntries(from: string, to: string): Promise<HabitPlanning> {
    return request<HabitPlanning>(`/api/me/planning/habits?from=${from}&to=${to}`)
}

export function createHabitPlanningEntry(payload: HabitPlanningEntryPayload): Promise<HabitPlanningEntry> {
    return request<HabitPlanningEntry>('/api/me/planning/habits', { method: 'POST', body: payload })
}

/** Replaces it whole: the dates to come follow it. */
export function updateHabitPlanningEntry(id: number, payload: HabitPlanningEntryPayload): Promise<HabitPlanningEntry> {
    return request<HabitPlanningEntry>(`/api/me/planning/habits/${id}`, { method: 'PUT', body: payload })
}

export function deleteHabitPlanningEntry(id: number): Promise<void> {
    return request<void>(`/api/me/planning/habits/${id}`, { method: 'DELETE' })
}

/** The task entries, and the dates they give over those days, open, done or to come: six weeks at most. */
export function fetchTaskPlanningEntries(from: string, to: string): Promise<TaskPlanning> {
    return request<TaskPlanning>(`/api/me/planning/tasks?from=${from}&to=${to}`)
}

/** A single date's task, or today's, is made at once. */
export function createTaskPlanningEntry(payload: TaskPlanningEntryPayload): Promise<TaskPlanningEntry> {
    return request<TaskPlanningEntry>('/api/me/planning/tasks', { method: 'POST', body: payload })
}

/** Replaces it whole: the dates to come follow it, the tasks already made stay. */
export function updateTaskPlanningEntry(id: number, payload: TaskPlanningEntryPayload): Promise<TaskPlanningEntry> {
    return request<TaskPlanningEntry>(`/api/me/planning/tasks/${id}`, { method: 'PUT', body: payload })
}

export function deleteTaskPlanningEntry(id: number): Promise<void> {
    return request<void>(`/api/me/planning/tasks/${id}`, { method: 'DELETE' })
}

/** The account's level and stats. */
export function fetchStatus(): Promise<Status> {
    return request<Status>('/api/me/status')
}

/** The book catalogue, searched by title, author, narrator, ISBN or ASIN, by title. */
export function fetchBooks(search: string, page = 1): Promise<Page<Book>> {
    const params = new URLSearchParams({ page: String(page) })
    if (search.trim() !== '') {
        params.set('search', search.trim())
    }

    return request<Page<Book>>(`/api/library/books?${params.toString()}`)
}

/** The whole library: the latest ended, started or added first. */
/** The whole library, each book with its readings and shelves: the page's tabs and its shelf filter are drawn from it. */
export function fetchUserBooks(): Promise<UserBook[]> {
    return request<UserBook[]>('/api/me/books')
}

export function createUserBook(bookId: number, editionId: number, status: ReadingStatus): Promise<UserBook> {
    return request<UserBook>('/api/me/books', { method: 'POST', body: { bookId, editionId, status } })
}

export interface UserBookChanges {
    rating: number | null
    review: string | null
}

export function updateUserBook(id: number, changes: UserBookChanges): Promise<UserBook> {
    return request<UserBook>(`/api/me/books/${id}`, { method: 'PUT', body: changes })
}

export function deleteUserBook(id: number): Promise<void> {
    return request<void>(`/api/me/books/${id}`, { method: 'DELETE' })
}

/** A book of the library on the shelves given, and off the others. */
export function updateUserBookShelves(id: number, shelfIds: number[]): Promise<UserBook> {
    return request<UserBook>(`/api/me/books/${id}/shelves`, { method: 'PUT', body: { shelfIds } })
}

/** The person's shelves, by name, the empty ones too. */
export function fetchShelves(): Promise<Shelf[]> {
    return request<Shelf[]>('/api/me/shelves')
}

export function createShelf(name: string): Promise<Shelf> {
    return request<Shelf>('/api/me/shelves', { method: 'POST', body: { name } })
}

export function updateShelf(id: number, name: string): Promise<Shelf> {
    return request<Shelf>(`/api/me/shelves/${id}`, { method: 'PUT', body: { name } })
}

export function deleteShelf(id: number): Promise<void> {
    return request<void>(`/api/me/shelves/${id}`, { method: 'DELETE' })
}

/** Reading a book of the library again: a new reading « En cours », started today. */
export function createReading(userBookId: number): Promise<UserBook> {
    return request<UserBook>(`/api/me/books/${userBookId}/readings`, { method: 'POST' })
}

/** The edition an open reading is read in: across formats its position is unsaid again. */
export function updateReadingEdition(id: number, editionId: number): Promise<UserBook> {
    return request<UserBook>(`/api/me/readings/${id}/edition`, { method: 'PUT', body: { editionId } })
}

export function updateReadingPosition(id: number, currentPosition: number | null): Promise<UserBook> {
    return request<UserBook>(`/api/me/readings/${id}/position`, { method: 'PUT', body: { currentPosition } })
}

/** The book wanted is had: « Envie » goes « À lire ». */
export function acquireReading(id: number): Promise<UserBook> {
    return request<UserBook>(`/api/me/readings/${id}/acquire`, { method: 'POST' })
}

export function startReading(id: number): Promise<UserBook> {
    return request<UserBook>(`/api/me/readings/${id}/start`, { method: 'POST' })
}

export function finishReading(id: number): Promise<UserBook> {
    return request<UserBook>(`/api/me/readings/${id}/finish`, { method: 'POST' })
}

export function abandonReading(id: number, stoppedAtPosition: number | null): Promise<UserBook> {
    return request<UserBook>(`/api/me/readings/${id}/abandon`, { method: 'POST', body: { stoppedAtPosition } })
}

export function reopenReading(id: number): Promise<UserBook> {
    return request<UserBook>(`/api/me/readings/${id}/reopen`, { method: 'POST' })
}

export function deleteReading(id: number): Promise<void> {
    return request<void>(`/api/me/readings/${id}`, { method: 'DELETE' })
}

/** The screen of mental arithmetic: each level, open or not, its record; what today earned. */
export function fetchArithmeticOverview(): Promise<ArithmeticOverview> {
    return request<ArithmeticOverview>('/api/me/arithmetic')
}

/** The sessions of mental arithmetic, the latest first, a page at a time. */
export function fetchArithmeticSessions(page: number): Promise<Page<ArithmeticSession>> {
    return request<Page<ArithmeticSession>>(`/api/me/arithmetic/sessions?page=${page}`)
}

/** A session started now at a level, with its first calculation. */
export function createArithmeticSession(level: number): Promise<ArithmeticSession> {
    return request<ArithmeticSession>('/api/me/arithmetic/sessions', { method: 'POST', body: { level } })
}

/** An answer, corrected by the server, which draws the next calculation. */
export function answerArithmeticQuestion(id: number, answer: number): Promise<ArithmeticSession> {
    return request<ArithmeticSession>(`/api/me/arithmetic/questions/${id}`, { method: 'PUT', body: { answer } })
}
