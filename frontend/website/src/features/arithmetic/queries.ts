import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import * as api from '../../api/endpoints'

const OVERVIEW = ['arithmetic'] as const
const HISTORY = ['arithmetic', 'sessions'] as const

/** The levels, open or not, their records, and what today earned. */
export function useArithmeticOverview() {
    return useQuery({
        queryKey: OVERVIEW,
        queryFn: api.fetchArithmeticOverview,
    })
}

/** The past sessions, a page at a time; the page shown stays while the next arrives. */
export function useArithmeticHistory(page: number) {
    return useQuery({
        queryKey: [...HISTORY, page],
        queryFn: () => api.fetchArithmeticSessions(page),
        placeholderData: keepPreviousData,
    })
}

/** Starting a session moves nothing shown: the screen is refreshed once it is over (`useRefreshArithmetic`). */
export function useCreateArithmeticSession() {
    return useMutation({ mutationFn: (level: number) => api.createArithmeticSession(level) })
}

/** Each answer comes back corrected with the next calculation; what it earned, with the answer's X-Experience. */
export function useAnswerArithmeticQuestion() {
    return useMutation({ mutationFn: ({ id, answer }: { id: number; answer: number }) => api.answerArithmeticQuestion(id, answer) })
}

/** A session over: the records, the levels, the day's experience and the history are read again. */
export function useRefreshArithmetic() {
    const queryClient = useQueryClient()

    return () => queryClient.invalidateQueries({ queryKey: OVERVIEW })
}
