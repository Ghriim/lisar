import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import * as api from '../../api/endpoints'
import type { ReadingStatus } from '../../api/types'

const LIBRARY = ['library'] as const
const BOOKS = ['books'] as const
const SHELVES = ['shelves'] as const

/** The whole library in one call, each book with its readings and shelves: the page's tabs and shelf filter are drawn from it. */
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
    return useLibraryMutation((userBookId: number) => api.createReading(userBookId))
}

export function useUpdateReadingEdition() {
    return useLibraryMutation(({ id, editionId }: { id: number; editionId: number }) => api.updateReadingEdition(id, editionId))
}

export function useUpdateReadingPosition() {
    return useLibraryMutation(({ id, position }: { id: number; position: number | null }) => api.updateReadingPosition(id, position))
}

export function useAcquireReading() {
    return useLibraryMutation((id: number) => api.acquireReading(id))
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

export function useUpdateUserBookShelves() {
    return useLibraryMutation(({ id, shelfIds }: { id: number; shelfIds: number[] }) => api.updateUserBookShelves(id, shelfIds))
}

/** The person's shelves, the empty ones too: how many books each holds is counted from the library. */
export function useShelves() {
    return useQuery({
        queryKey: SHELVES,
        queryFn: api.fetchShelves,
    })
}

/** A shelf renamed or deleted shows on the books it holds: both lists are asked again. */
function useShelfMutation<TVariables, TResult>(mutationFn: (variables: TVariables) => Promise<TResult>) {
    const queryClient = useQueryClient()

    return useMutation({
        mutationFn,
        onSuccess: async () => {
            await Promise.all([queryClient.invalidateQueries({ queryKey: SHELVES }), queryClient.invalidateQueries({ queryKey: LIBRARY })])
        },
    })
}

export function useCreateShelf() {
    return useShelfMutation((name: string) => api.createShelf(name))
}

export function useUpdateShelf() {
    return useShelfMutation(({ id, name }: { id: number; name: string }) => api.updateShelf(id, name))
}

export function useDeleteShelf() {
    return useShelfMutation((id: number) => api.deleteShelf(id))
}
