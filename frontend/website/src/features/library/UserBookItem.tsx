import { Ban, Check, Eye, PackageCheck, Pencil, Play } from 'lucide-react'
import { ApiError } from '../../api/client'
import type { Reading, UserBook } from '../../api/types'
import { humanise } from '../../api/violations'
import { Chip, IconButton, ListItem, ProgressBar } from '../../components'
import { BookCover } from './BookCover'
import { useAcquireReading, useFinishReading, useStartReading } from './queries'
import { authorsOf, communityRatingOf, editionOf, formatDate, formatExperience, formatLength, formatPosition, isInHand, lengthOf, progressOf, shownReading } from './readingFormat'

interface UserBookItemProps {
    userBook: UserBook
    /** Opens the window to note where the person is. */
    onNotePosition: (userBook: UserBook, reading: Reading) => void
    /** Opens the window that asks where it stopped. */
    onAbandon: (userBook: UserBook, reading: Reading) => void
    /** Opens the book's window: everything about it, and its readings. */
    onView: (userBook: UserBook) => void
}

/**
 * A book of the library as a line, in the edition its reading is read in — pages on paper, time in
 * audio: the cover, the title and the authors, then what the reading it
 * is shown by calls for — the progress and the ways to end it while open, the date and what it
 * earned once ended, the ways to have it or start it while wanted — the readers' rating, once anyone
 * gave one, the person's own, once given, and its shelves.
 */
export function UserBookItem({ userBook, onNotePosition, onAbandon, onView }: UserBookItemProps) {
    const acquire = useAcquireReading()
    const start = useStartReading()
    const finish = useFinishReading()
    const reading = shownReading(userBook)
    const edition = editionOf(reading, userBook)
    const isAudio = edition.format === 'audio'
    const title = userBook.book.title

    const failure = [acquire.error, start.error, finish.error].find((one) => one !== null)
    const error = failure instanceof ApiError ? humanise(failure.violationsFor('status')[0] ?? failure.code ?? 'action_failed') : null
    const busy = acquire.isPending || start.isPending || finish.isPending
    const endedOn = formatDate(reading.endedAt)

    return (
        <ListItem
            title={title}
            icon={<BookCover edition={edition} />}
            note={authorsOf(userBook.book)}
            error={error}
            meta={
                <>
                    {reading.status === 'read' && (
                        <>
                            <Chip tone="xp">{formatExperience(reading.experience)}</Chip>
                            {endedOn !== null && <Chip>Lu le {endedOn}</Chip>}
                        </>
                    )}
                    {reading.status === 'abandoned' && (
                        <>
                            <Chip tone="xp">{formatExperience(reading.experience)}</Chip>
                            <Chip>
                                Arrêté {isAudio ? 'à' : 'p.'} {formatPosition(reading.stoppedAtPosition ?? 0, edition)} / {formatPosition(lengthOf(edition), edition)}
                            </Chip>
                            {endedOn !== null && <Chip>le {endedOn}</Chip>}
                        </>
                    )}
                    {isAudio && <Chip>Audio</Chip>}
                    {(reading.status === 'to_read' || reading.status === 'wishlist') && <Chip>{formatLength(edition)}</Chip>}
                    {userBook.book.ratingAverage !== null && <Chip>★ {communityRatingOf(userBook.book)}</Chip>}
                    {userBook.rating !== null && <Chip>Ma note {userBook.rating} / 10</Chip>}
                    {userBook.shelves.map((shelf) => (
                        <Chip key={shelf.id}>{shelf.name}</Chip>
                    ))}
                </>
            }
            footer={
                reading.status === 'reading' ? (
                    <div className="reading-progress">
                        <ProgressBar
                            value={reading.currentPosition ?? 0}
                            max={lengthOf(edition)}
                            label={
                                isAudio
                                    ? `${formatPosition(reading.currentPosition ?? 0, edition)} écoutées sur ${formatPosition(lengthOf(edition), edition)}`
                                    : `Page ${reading.currentPosition ?? 0} sur ${lengthOf(edition)}`
                            }
                        />
                        <span className="reading-progress-count">{progressOf(reading, edition)}</span>
                    </div>
                ) : undefined
            }
            actions={
                <>
                    {reading.status === 'wishlist' && (
                        <IconButton icon={PackageCheck} label="Je l’ai" subject={title} variant="primary" disabled={busy} onClick={() => acquire.mutate(reading.id)} />
                    )}
                    {(reading.status === 'to_read' || reading.status === 'wishlist') && (
                        <IconButton icon={Play} label="Commencer" subject={title} disabled={busy} onClick={() => start.mutate(reading.id)} />
                    )}
                    {reading.status === 'reading' && (
                        <IconButton
                            icon={Pencil}
                            label={isAudio ? 'Noter le temps écouté' : 'Noter la page'}
                            subject={title}
                            onClick={() => onNotePosition(userBook, reading)}
                        />
                    )}
                    {isInHand(reading) && (
                        <>
                            <IconButton icon={Check} label="Terminer" subject={title} variant="primary" disabled={busy} onClick={() => finish.mutate(reading.id)} />
                            <IconButton icon={Ban} label="Abandonner" subject={title} disabled={busy} onClick={() => onAbandon(userBook, reading)} />
                        </>
                    )}
                    <IconButton icon={Eye} label="Consulter" subject={title} onClick={() => onView(userBook)} />
                </>
            }
        />
    )
}
