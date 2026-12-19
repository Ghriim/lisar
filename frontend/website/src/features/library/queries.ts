import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import * as api from '../../api/endpoints'
import type { ReadingStatus } from '../../api/types'

const LIBRARY = ['library'] as const
const BOOKS = ['books'] as const

/** The whole library in one call, each book with its readings: the page's four tabs are drawn from it. */
export function useLibrary() {
    return useQuery({
        queryKey: LIBRARY,
        queryFn: api.fetchUserBooks,
    })
}

/** The catalogue, searched by title, author, narrator, ISBN or ASIN; the previous answer stays while the next arrives. */
export function useBooks(search: string) {
    return useQuery({
        queryKey: [...BOOKS, search.trim()],
        queryFn: () => api.fetchBooks(search),
        placeholderData: keepPreviousData,
    })
}

/** Every write moves the library; what it earned comes back with the answer's X-Experience. */
function useLibraryMutation<TVariables, TResult>(mutationFn: (variables: TVariables) => Promise<TResult>) {
    const queryClient = useQueryClient()

    return useMutation({
        mutationFn,
        onSuccess: async () => {
            await queryClient.invalidateQueries({ queryKey: LIBRARY })
        },
    })
}

export function useCreateUserBook() {
    return useLibraryMutation(({ bookId, editionId, status }: { bookId: number; editionId: number; status: ReadingStatus }) =>
        api.createUserBook(bookId, editionId, status),
    )
}

export function useUpdateUserBook() {
    return useLibraryMutation(({ id, changes }: { id: number; changes: api.UserBookChanges }) => api.updateUserBook(id, changes))
}

export function useDeleteUserBook() {
    return useLibraryMutation((id: number) => api.deleteUserBook(id))
}

export function useCreateReading() {
    return useLibraryMutation(({ userBookId, status }: { userBookId: number; status: ReadingStatus }) => api.createReading(userBookId, status))
}

export function useUpdateReadingPosition() {
    return useLibraryMutation(({ id, position }: { id: number; position: number | null }) => api.updateReadingPosition(id, position))
}

export function useStartReading() {
    return useLibraryMutation((id: number) => api.startReading(id))
}

export function useFinishReading() {
    return useLibraryMutation((id: number) => api.finishReading(id))
}

export function useAbandonReading() {
    return useLibraryMutation(({ id, position }: { id: number; position: number | null }) => api.abandonReading(id, position))
}

export function useReopenReading() {
    return useLibraryMutation((id: number) => api.reopenReading(id))
}

export function useDeleteReading() {
    return useLibraryMutation((id: number) => api.deleteReading(id))
}
