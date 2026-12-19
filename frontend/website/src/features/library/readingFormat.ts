import type { Book, Edition, Reading, ReadingStatus, UserBook } from '../../api/types'

export const STATUS_LABELS: Record<ReadingStatus, string> = {
    reading: 'En cours',
    to_read: 'À lire',
    read: 'Lu',
    abandoned: 'Abandonné',
}

export function isOpen(reading: Reading): boolean {
    return reading.status === 'to_read' || reading.status === 'reading'
}

/**
 * The reading a book of the library is shown by: its open one — it has one at most — or else its
 * latest. Its tab, its line and its actions are that reading's.
 */
export function shownReading(userBook: UserBook): Reading {
    return userBook.readings.find(isOpen) ?? userBook.readings[0]
}

/** « Terry Pratchett, Neil Gaiman », in the cover's order. */
export function authorsOf(book: Book): string {
    return book.authors.map((author) => author.name).join(', ')
}

/** « Gallimard · 186 pages · ISBN 9782070360024 »: what tells one edition from another. */
export function editionLabel(edition: Edition): string {
    return [edition.publisher?.name ?? 'Éditeur inconnu', `${edition.pageCount} pages`, edition.isbn === null ? null : `ISBN ${edition.isbn}`]
        .filter((part) => part !== null)
        .join(' · ')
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

/** « 120 / 300 »: where the person is, 0 until they say, in the edition they own. */
export function progressOf(reading: Reading, edition: Edition): string {
    return `${reading.currentPage ?? 0} / ${edition.pageCount}`
}

/** A number typed in a field, or null when it holds none. */
export function parsePage(value: string): number | null {
    return value.trim() === '' ? null : Number(value)
}
