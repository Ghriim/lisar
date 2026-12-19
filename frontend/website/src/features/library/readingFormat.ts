import type { Reading, ReadingStatus } from '../../api/types'

export const STATUS_LABELS: Record<ReadingStatus, string> = {
    reading: 'En cours',
    to_read: 'À lire',
    read: 'Lu',
    abandoned: 'Abandonné',
}

/** « +3 000 XP »: a book earns in thousands. */
export function formatExperience(experience: number): string {
    return `+${experience.toLocaleString('fr-FR')} XP`
}

/** « 5 oct. 2026 », in the person's own time zone. */
export function formatDate(instant: string | null): string | null {
    return instant === null
        ? null
        : new Date(instant).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
}

/** « 120 / 300 »: where the person is, 0 until they say. */
export function progressOf(reading: Reading): string {
    return `${reading.currentPage ?? 0} / ${reading.book.pageCount}`
}

/** A number typed in a field, or null when it holds none. */
export function parsePage(value: string): number | null {
    return value.trim() === '' ? null : Number(value)
}
