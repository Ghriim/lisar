import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import * as api from '../../api/endpoints'
import type { ReadingStatus } from '../../api/types'

const READINGS = ['readings'] as const
const BOOKS = ['books'] as const

/** The whole library in one call: the page's four tabs are drawn from it. */
export function useReadings() {
    return useQuery({
        queryKey: READINGS,
        queryFn: api.fetchReadings,
    })
}

/** The catalogue, searched by title or author; the previous answer stays while the next arrives. */
export function useBooks(search: string) {
    return useQuery({
        queryKey: [...BOOKS, search.trim()],
        queryFn: () => api.fetchBooks(search),
        placeholderData: keepPreviousData,
    })
}

/** Every write moves the library; what it earned comes back with the answer's X-Experience. */
function useReadingMutation<TVariables, TResult>(mutationFn: (variables: TVariables) => Promise<TResult>) {
    const queryClient = useQueryClient()

    return useMutation({
        mutationFn,
        onSuccess: async () => {
            await queryClient.invalidateQueries({ queryKey: READINGS })
        },
    })
}

export function useCreateReading() {
    return useReadingMutation(({ bookId, status }: { bookId: number; status: ReadingStatus }) => api.createReading(bookId, status))
}

export function useUpdateReadingPage() {
    return useReadingMutation(({ id, page }: { id: number; page: number | null }) => api.updateReadingPage(id, page))
}

export function useStartReading() {
    return useReadingMutation((id: number) => api.startReading(id))
}

export function useFinishReading() {
    return useReadingMutation((id: number) => api.finishReading(id))
}

export function useAbandonReading() {
    return useReadingMutation(({ id, page }: { id: number; page: number | null }) => api.abandonReading(id, page))
}

export function useReopenReading() {
    return useReadingMutation((id: number) => api.reopenReading(id))
}

export function useDeleteReading() {
    return useReadingMutation((id: number) => api.deleteReading(id))
}
