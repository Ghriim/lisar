import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import * as api from '../../api/endpoints'
import type { Habit } from '../../api/types'
import { PLANNING } from '../planning/queries'

const HABITS = ['habits'] as const

/** The kept habits, named only: the planning form's list to choose from. */
export function useHabits() {
    return useQuery({
        queryKey: [...HABITS, 'list'],
        queryFn: api.fetchHabits,
    })
}

/** The dashboard's list: only the habits today asks for — which ones is the API's to say. */
export function useTodayHabits() {
    return useQuery({
        queryKey: [...HABITS, 'today'],
        queryFn: api.fetchTodayHabits,
    })
}

/**
 * Ticking and un-ticking both answer with the habit they changed, so its line is refreshed from
 * the answer at once. Today's list is then re-read all the same: the habits still to do come first,
 * and which line goes where is the API's to say. The catalogue, which draws the same line, and
 * today's date on the planning follow, re-read.
 */
function useCompletionMutation(mutationFn: (habitId: number) => Promise<Habit>) {
    const queryClient = useQueryClient()

    return useMutation({
        mutationFn,
        onSuccess: async (habit) => {
            // Today's list gets the habit's line from the answer; the named-only list has nothing to refresh.
            queryClient.setQueryData<Habit[]>([...HABITS, 'today'], (habits) =>
                habits?.map((current) => (current.habitId === habit.habitId ? habit : current)),
            )
            await Promise.all([
                queryClient.invalidateQueries({ queryKey: [...HABITS, 'today'] }),
                queryClient.invalidateQueries({ queryKey: [...HABITS, 'subscriptions'] }),
                queryClient.invalidateQueries({ queryKey: PLANNING }),
            ])
        },
    })
}

export function useCompleteHabit() {
    return useCompletionMutation(api.completeHabit)
}

export function useUncompleteHabit() {
    return useCompletionMutation(api.uncompleteHabit)
}

export function useHabitSubscriptions() {
    return useQuery({
        queryKey: [...HABITS, 'subscriptions'],
        queryFn: api.fetchHabitSubscriptions,
    })
}

/**
 * Subscribing or dropping changes both the catalogue (the flag) and the kept list (a row appears
 * or leaves), so both are refetched — and the planning, which a dropped habit leaves with its
 * entries.
 */
function useSubscriptionMutation(mutationFn: (habitId: number) => Promise<unknown>) {
    const queryClient = useQueryClient()

    return useMutation({
        mutationFn,
        onSuccess: async () => {
            await Promise.all([
                queryClient.invalidateQueries({ queryKey: [...HABITS, 'subscriptions'] }),
                queryClient.invalidateQueries({ queryKey: [...HABITS, 'list'] }),
                queryClient.invalidateQueries({ queryKey: [...HABITS, 'today'] }),
                queryClient.invalidateQueries({ queryKey: PLANNING }),
            ])
        },
    })
}

export function useSubscribeHabit() {
    return useSubscriptionMutation(api.subscribeHabit)
}

export function useUnsubscribeHabit() {
    return useSubscriptionMutation(api.unsubscribeHabit)
}
