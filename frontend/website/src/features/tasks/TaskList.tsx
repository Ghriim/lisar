import { FolderCog, Plus, Sun } from 'lucide-react'
import { useState } from 'react'
import type { Task, Todo } from '../../api/types'
import { Alert, EmptyState, FoldGroup, IconButton, Loader, Modal, SectionHeading, SystemPanel, Tabs } from '../../components'
import { CategoryManager } from '../categories/CategoryManager'
import { groupByCategory } from '../categories/groupByCategory'
import { TaskComposer } from './TaskComposer'
import { TaskDetail } from './TaskDetail'
import { TaskItem } from './TaskItem'
import { useOverviewTasks, useTasks } from './queries'
import { countTasks, formatTodayHeading, isDoneToday, isDueByToday, today } from './taskDisplay'

/**
 * What the window above the list is currently for. Closed means there is no window.
 *
 * Reading a task and editing it are the same window in two states: the title opens it read-only,
 * and its pencil turns it into the form without ever closing.
 */
type Panel =
    | { mode: 'view'; task: Task }
    | { mode: 'edit'; task: Task }
    | { mode: 'create'; parent: Task | null }
    | null

type View = 'open' | 'done'

/** The dashboard's three tabs. A task shows in each it belongs to. */
type DashboardTab = 'favorites' | 'today' | 'late'

/**
 * Where the list's tasks come from: one TODO — the TODOs page — or the overview the API answers
 * across the active ones, for the dashboard.
 */
export type TaskSource = { kind: 'todo'; todo: Todo } | { kind: 'overview' }

interface TaskListProps {
    source: TaskSource
    /** The section's title: « Tâches » on the dashboard, the TODO's on its page. */
    title?: string
}

const FAILURE = 'Le System ne répond pas. Réessaie dans un instant.'

/**
 * The task list, with every window it opens. One TODO on the TODOs page, with its two tabs; the
 * overview on the dashboard, with its three — one component, so the two can never drift apart.
 *
 * On a TODO's page, tasks come in two places, never both: « Aujourd'hui » holds the ones due today
 * or late, and those of them ticked off today, ticked; each category holds the rest, no date or a
 * date to come. A category left with nothing is not shown.
 *
 * On the dashboard, « Favorites », « Aujourd'hui » and « En retard » are read off one call, and a
 * task shows in every tab it belongs to — each tab by category.
 */
export function TaskList({ source, title = 'Tâches' }: TaskListProps) {
    const [view, setView] = useState<View>('open')
    // Null until the overview first answers: the tab open on arrival depends on what it holds.
    const [chosenTab, setDashboardTab] = useState<DashboardTab | null>(null)
    const [panel, setPanel] = useState<Panel>(null)
    const [managingCategories, setManagingCategories] = useState(false)

    const todoId = source.kind === 'todo' ? source.todo.id : null
    const isTodo = source.kind === 'todo'

    // On a TODO's page, both lists whichever tab is shown: the open count heads the tabs, and
    // « Aujourd'hui » keeps the ones ticked off today, ticked. The overview holds both at once.
    const open = useTasks(false, todoId, isTodo)
    const done = useTasks(true, todoId, isTodo)
    const overview = useOverviewTasks(!isTodo)
    const shownView = isTodo ? view : 'open'
    const shown = !isTodo ? overview : shownView === 'open' ? open : done

    const close = () => setPanel(null)
    const onView = (task: Task) => setPanel({ mode: 'view', task })

    const day = today()
    const all = isTodo ? [...(open.data ?? []), ...(done.data ?? [])] : (overview.data ?? [])
    // What is listed: the open tasks, and those ticked off today — still shown, ticked, so the day's
    // work stays in sight.
    const listed = all.filter((task) => task.state !== 'done' || isDoneToday(task, day))
    // A TODO's « Aujourd'hui »: due today or late, open or ticked off today. Its undated or later
    // tasks go in the categories.
    const todayTasks = listed.filter((task) => isDueByToday(task, day))

    // The dashboard's tabs, each read off the same answer: one call, and switching asks nothing.
    const dashboardTasks: Record<DashboardTab, Task[]> = {
        favorites: listed.filter((task) => task.isFavorite),
        today: listed.filter((task) => task.dueDate === day),
        late: listed.filter((task) => task.dueDate !== null && task.dueDate < day),
    }
    // On arrival, « Aujourd'hui » — unless it is empty and « Favorites » is not. Decided once, on
    // the first answer, so the tab never moves under the player's feet afterwards.
    if (null === chosenTab && overview.isSuccess) {
        setDashboardTab(0 === dashboardTasks.today.length && 0 < dashboardTasks.favorites.length ? 'favorites' : 'today')
    }
    const dashboardTab = chosenTab ?? 'today'
    const tabLabel = (label: string, tab: DashboardTab) => {
        if (!overview.isSuccess) {
            return label
        }
        const tasks = dashboardTasks[tab]

        return `${label} · ${tasks.filter((task) => task.state === 'done').length} / ${tasks.length}`
    }

    const categoryGroups = groupByCategory(listed, (task) => task.category).map((group) => {
        const left = group.items.filter((task) => !isDueByToday(task, day))
        const inToday = group.items.length - left.length

        // A category whose every task is in « Aujourd'hui » has nothing left to show here.
        if (left.length === 0) {
            return null
        }

        return (
            <FoldGroup
                key={group.label}
                label={group.label}
                count={countTasks(left.length)}
                note={inToday > 0 ? `+${inToday} dans Aujourd’hui` : undefined}
            >
                {left.map((task) => (
                    <TaskItem key={task.id} task={task} onView={onView} />
                ))}
            </FoldGroup>
        )
    })

    return (
        <section className="board-section" aria-labelledby="tasks-title">
            <SectionHeading
                id="tasks-title"
                title={title}
                actions={
                    <>
                        <IconButton icon={FolderCog} label="Gérer les catégories" large onClick={() => setManagingCategories(true)} />
                        <IconButton icon={Plus} label="Créer une tâche" variant="primary" large onClick={() => setPanel({ mode: 'create', parent: null })} />
                    </>
                }
            />

            <SystemPanel className="task-board">
                {!isTodo && (
                    <Tabs<DashboardTab>
                        current={dashboardTab}
                        onChange={setDashboardTab}
                        tabs={[
                            { value: 'favorites', label: tabLabel('Favorites', 'favorites') },
                            { value: 'today', label: tabLabel('Aujourd’hui', 'today') },
                            { value: 'late', label: tabLabel('En retard', 'late') },
                        ]}
                    />
                )}

                {isTodo && (
                    <Tabs<View>
                        current={view}
                        onChange={setView}
                        tabs={[
                            { value: 'open', label: open.data === undefined ? 'Actives' : `Actives · ${open.data.length}` },
                            { value: 'done', label: 'Terminées' },
                        ]}
                    />
                )}

                {shown.isPending && <Loader />}
                {shown.isError && <Alert>{FAILURE}</Alert>}

                {!isTodo && overview.isSuccess && (
                    <ByCategory tasks={dashboardTasks[dashboardTab]} empty={DASHBOARD_EMPTY[dashboardTab]} onView={onView} />
                )}

                {isTodo && shown.isSuccess && shownView === 'open' && (
                    <>
                        <div className="task-group">
                            <div className="task-today-heading">
                                <Sun size={14} strokeWidth={2} className="task-today-icon" aria-hidden />
                                <span className="task-today-title">Aujourd’hui</span>
                                <span className="task-today-date">{formatTodayHeading()} · retards inclus</span>
                                <GroupProgress tasks={todayTasks} />
                            </div>
                            {todayTasks.length === 0 ? (
                                <p className="task-group-empty">Rien pour aujourd’hui.</p>
                            ) : (
                                todayTasks.map((task) => <TaskItem key={task.id} task={task} onView={onView} inToday />)
                            )}
                        </div>

                        {categoryGroups}
                    </>
                )}

                {shown.isSuccess && shownView === 'done' && (
                    <>
                        {shown.data.length === 0 && <EmptyState>Aucune tâche terminée.</EmptyState>}
                        {groupByCategory(shown.data, (task) => task.category).map((group) => (
                            <FoldGroup key={group.label} label={group.label} count={countTasks(group.items.length)}>
                                {group.items.map((task) => (
                                    <TaskItem key={task.id} task={task} onView={onView} />
                                ))}
                            </FoldGroup>
                        ))}
                    </>
                )}
            </SystemPanel>

            {managingCategories && (
                <Modal title="Catégories" onClose={() => setManagingCategories(false)}>
                    <CategoryManager />
                </Modal>
            )}

            {panel !== null && (
                <Modal title={panelTitle(panel)} onClose={close}>
                    {panel.mode === 'view' ? (
                        <TaskDetail
                            task={panel.task}
                            onEdit={(task) => setPanel({ mode: 'edit', task })}
                            onAddSubtask={() => setPanel({ mode: 'create', parent: panel.task })}
                            onDeleted={close}
                        />
                    ) : (
                        <TaskComposer
                            parent={panel.mode === 'create' ? panel.parent : null}
                            editing={panel.mode === 'edit' ? panel.task : null}
                            defaultTodoId={todoId}
                            onDone={close}
                        />
                    )}
                </Modal>
            )}
        </section>
    )
}

const DASHBOARD_EMPTY: Record<DashboardTab, string> = {
    favorites: 'Aucune tâche en favori.',
    today: 'Rien pour aujourd’hui.',
    late: 'Aucune tâche en retard.',
}

/** A dashboard tab's tasks, by category then by priority — the order the API answers in. */
function ByCategory({ tasks, empty, onView }: { tasks: Task[]; empty: string; onView: (task: Task) => void }) {
    if (tasks.length === 0) {
        return <p className="task-group-empty">{empty}</p>
    }

    return (
        <>
            {groupByCategory(tasks, (task) => task.category).map((group) => (
                <FoldGroup key={group.label} label={group.label} count={countTasks(group.items.length)}>
                    {group.items.map((task) => (
                        <TaskItem key={task.id} task={task} onView={onView} />
                    ))}
                </FoldGroup>
            ))}
        </>
    )
}

/** « 1 / 3 »: of a group's tasks, how many are done — on the right of its heading. */
function GroupProgress({ tasks }: { tasks: Task[] }) {
    const doneCount = tasks.filter((task) => task.state === 'done').length

    return (
        <span className="task-today-progress" aria-label={`${doneCount} sur ${tasks.length} terminées`}>
            <span className="task-today-done">{doneCount}</span>
            <span className="task-today-total"> / {tasks.length}</span>
        </span>
    )
}

function panelTitle(panel: NonNullable<Panel>): string {
    if (panel.mode === 'view') {
        // Generic on purpose: the task's own title is the first field inside the window, and
        // saying it twice in the same box says it once too often.
        return 'Détails de la tâche'
    }

    if (panel.mode === 'edit') {
        return 'Modifier la tâche'
    }

    return panel.parent === null ? 'Nouvelle tâche' : `Sous-tâche de « ${panel.parent.title} »`
}
