import type { Book, Edition, Reading, ReadingStatus, UserBook } from '../../api/types'

export const STATUS_LABELS: Record<ReadingStatus, string> = {
    wishlist: 'Envie',
    reading: 'En cours',
    to_read: 'À lire',
    read: 'Lu',
    abandoned: 'Abandonné',
}

/** Not ended yet: wanted, to read or under way. A book is read one time at once. */
export function isOpen(reading: Reading): boolean {
    return reading.status === 'wishlist' || isInHand(reading)
}

/** Had and not ended: what is finished or given up on — a book wanted is had first. */
export function isInHand(reading: Reading): boolean {
    return reading.status === 'to_read' || reading.status === 'reading'
}

/** « Classiques, Vacances 2027 »; null on none. */
export function shelvesOf(userBook: UserBook): string | null {
    return userBook.shelves.length === 0 ? null : userBook.shelves.map((shelf) => shelf.name).join(', ')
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

/** « 7,5 / 10 · 2 votes »: the community's rating; null when nobody rated it. */
export function communityRatingOf(book: Book): string | null {
    if (book.ratingAverage === null) {
        return null
    }

    const average = book.ratingAverage.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })

    return `${average} / 10 · ${book.ratingCount} ${book.ratingCount > 1 ? 'votes' : 'vote'}`
}

/** « Aventure, Philosophie », by name; null with none. */
export function secondaryGenresOf(book: Book): string | null {
    return book.secondaryGenres.length === 0 ? null : book.secondaryGenres.map((genre) => genre.name).join(', ')
}

/** « Le Cycle de Dune · tome 1 », « Le Cycle de Dune » when not numbered; null outside a series. */
export function seriesOf(book: Book): string | null {
    if (book.series === null) {
        return null
    }

    return book.seriesNumber === null ? book.series.name : `${book.series.name} · tome ${book.seriesNumber}`
}

/** « Folio · n° 2 », « Folio Junior » when not numbered; null outside a collection. */
export function collectionOf(edition: Edition): string | null {
    if (edition.collection === null) {
        return null
    }

    return edition.collectionNumber === null ? edition.collection.name : `${edition.collection.name} · n° ${edition.collectionNumber}`
}

/**
 * An edition's length in its unit: its pages, or its minutes in audio — whose theoretical pages are
 * what it earns by, never shown.
 */
export function lengthOf(edition: Edition): number {
    return (edition.format === 'audio' ? edition.durationMinutes : edition.pageCount) ?? 0
}

/** « 12 h 30 », « 45 min ». */
export function formatMinutes(minutes: number): string {
    const hours = Math.floor(minutes / 60)
    const rest = minutes % 60
    if (hours === 0) {
        return `${rest} min`
    }

    return `${hours} h ${String(rest).padStart(2, '0')}`
}

/** A position in the edition's unit: « 120 », or « 3 h 20 » in audio. */
export function formatPosition(position: number, edition: Edition): string {
    return edition.format === 'audio' ? formatMinutes(position) : String(position)
}

/** « 416 pages », « 12 h 30 d’écoute ». */
export function formatLength(edition: Edition): string {
    return edition.format === 'audio' ? `${formatMinutes(lengthOf(edition))} d’écoute` : `${lengthOf(edition)} pages`
}

/** « Inès Ondes, Marc Timbre », in the credits' order. */
export function narratorsOf(edition: Edition): string {
    return edition.narrators.map((narrator) => narrator.name).join(', ')
}

/**
 * « Gallimard · Folio n° 2 · 186 pages · ISBN 9782070360024 », « Audio · Audiolib · 12 h 30 d’écoute · lu par
 * Inès Ondes »: what tells one edition from another.
 */
export function editionLabel(edition: Edition): string {
    return [
        edition.format === 'audio' ? 'Audio' : null,
        edition.publisher?.name ?? 'Éditeur inconnu',
        edition.collection === null ? null : edition.collectionNumber === null ? edition.collection.name : `${edition.collection.name} n° ${edition.collectionNumber}`,
        formatLength(edition),
        edition.narrators.length > 0 ? `lu par ${narratorsOf(edition)}` : null,
        edition.isbn === null ? null : `ISBN ${edition.isbn}`,
    ]
        .filter((part) => part !== null)
        .join(' · ')
}

/** The edition a reading is read in: chosen while open, the one it was read in once ended. Always one of the book's. */
export function editionOf(reading: Reading, userBook: UserBook): Edition {
    return userBook.book.editions.find((edition) => edition.id === reading.editionId) ?? userBook.book.editions[0]
}

/** The book's current edition: its open reading's, or else its latest's — the cover, the first of « Éditions ». */
export function currentEdition(userBook: UserBook): Edition {
    return editionOf(shownReading(userBook), userBook)
}

/** An edition the person has: one they have a reading in, and how many. */
export interface EditionRead {
    edition: Edition
    readingCount: number
}

/**
 * The editions the person has of a book: each one a reading of theirs is in, once, with how many
 * readings — the current one first, then by their latest reading, the latest first.
 */
export function editionsRead(userBook: UserBook): EditionRead[] {
    const current = currentEdition(userBook)
    const byEdition = new Map<number, EditionRead>([[current.id, { edition: current, readingCount: 0 }]])
    // The readings come the latest first: the order they are met in is the order wanted.
    for (const reading of userBook.readings) {
        const edition = editionOf(reading, userBook)
        const known = byEdition.get(edition.id)
        if (known === undefined) {
            byEdition.set(edition.id, { edition, readingCount: 1 })
        } else {
            known.readingCount += 1
        }
    }

    return [...byEdition.values()]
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

/** « 120 / 300 pages », « 3 h 20 / 12 h 30 »: where the person is, 0 until they say — the unit always said. */
export function progressOf(reading: Reading, edition: Edition): string {
    const progress = `${formatPosition(reading.currentPosition ?? 0, edition)} / ${formatPosition(lengthOf(edition), edition)}`

    return edition.format === 'audio' ? progress : `${progress} pages`
}

/** What the book's ended readings earned, added up; null while none has ended. */
export function experienceEarned(userBook: UserBook): number | null {
    const ended = userBook.readings.filter((reading) => !isOpen(reading))

    return ended.length === 0 ? null : ended.reduce((sum, reading) => sum + reading.experience, 0)
}

/** What finishing its open reading would earn; null with none open. */
export function experienceToEarn(userBook: UserBook): number | null {
    return userBook.readings.find(isOpen)?.experience ?? null
}

/** A page typed in a field, or null when it holds none. */
export function parsePage(value: string): number | null {
    return value.trim() === '' ? null : Number(value)
}

/** A time typed as « 3:20 », « 3h20 » or « 200 » (minutes), in minutes; null when it holds none, NaN when unreadable. */
export function parseMinutes(value: string): number | null {
    const typed = value.trim()
    if (typed === '') {
        return null
    }
    const clock = /^(\d+)\s*[:h]\s*(\d{1,2})?$/i.exec(typed)
    if (clock !== null) {
        return Number(clock[1]) * 60 + Number(clock[2] ?? 0)
    }

    return /^\d+$/.test(typed) ? Number(typed) : Number.NaN
}

/** A position in the field's text: the page, or « 3:20 » in audio. */
export function positionText(position: number | null, edition: Edition): string {
    if (position === null) {
        return ''
    }

    return edition.format === 'audio' ? `${Math.floor(position / 60)}:${String(position % 60).padStart(2, '0')}` : String(position)
}
