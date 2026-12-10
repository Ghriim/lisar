import type { Habit } from '../../api/types'

/**
 * How many calendar days its run in progress has lasted, today included, as the API reads it: its
 * planned days kept one after the other, the days between them counted too. 0 without a run.
 */
export function habitStreak(habit: Habit): number {
    return habit.run
}
