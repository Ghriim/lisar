import { RefreshCw } from 'lucide-react'
import type { Habit } from '../../api/types'
import { CheckToggle, Tooltip } from '../../components'
import { useCompleteHabit, useUncompleteHabit } from './queries'

/**
 * Today's tick of a kept habit, wherever its line is drawn — the dashboard, the kept habits'
 * window, the catalogue. A tracker-fed habit carries none: it is kept on its own when its tracker
 * crosses the mark, which the sign in its place says.
 */
export function HabitTick({ habit }: { habit: Habit }) {
    const complete = useCompleteHabit()
    const uncomplete = useUncompleteHabit()
    const pending = complete.isPending || uncomplete.isPending

    if (habit.sourceKind !== 'manual') {
        return (
            <Tooltip label="Validée automatiquement">
                <span className="habit-auto" role="img" tabIndex={0} aria-label={`${habit.name} : validée automatiquement`}>
                    <RefreshCw size={16} strokeWidth={1.6} aria-hidden />
                </span>
            </Tooltip>
        )
    }

    return (
        <CheckToggle
            checked={habit.isCompletedToday}
            label="Valider aujourd’hui"
            subject={habit.name}
            small
            disabled={pending}
            onToggle={() => (habit.isCompletedToday ? uncomplete.mutate(habit.habitId) : complete.mutate(habit.habitId))}
        />
    )
}
