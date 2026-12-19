import { Ban, Check, Eye, Pencil, Play } from 'lucide-react'
import { ApiError } from '../../api/client'
import type { Reading } from '../../api/types'
import { humanise } from '../../api/violations'
import { Chip, IconButton, ListItem, ProgressBar } from '../../components'
import { BookCover } from './BookCover'
import { useFinishReading, useStartReading } from './queries'
import { formatDate, formatExperience, progressOf } from './readingFormat'

interface ReadingItemProps {
    reading: Reading
    /** Opens the window to note the page the person is at. */
    onNotePage: (reading: Reading) => void
    /** Opens the window that asks where it stopped. */
    onAbandon: (reading: Reading) => void
    /** Opens the reading's details, where it is reopened or deleted. */
    onView: (reading: Reading) => void
}

/**
 * A reading as a line: the cover, the title and the author, then what its status calls for —
 * the progress and the ways to end it while open, the date and what it earned once ended.
 */
export function ReadingItem({ reading, onNotePage, onAbandon, onView }: ReadingItemProps) {
    const start = useStartReading()
    const finish = useFinishReading()
    const title = reading.book.title

    const failure = [start.error, finish.error].find((one) => one !== null)
    const error = failure instanceof ApiError ? humanise(failure.violationsFor('status')[0] ?? failure.code ?? 'action_failed') : null
    const busy = start.isPending || finish.isPending
    const isOpen = reading.status === 'to_read' || reading.status === 'reading'
    const endedOn = formatDate(reading.endedAt)

    return (
        <ListItem
            title={title}
            icon={<BookCover book={reading.book} />}
            note={reading.book.author}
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
                                Arrêté p. {reading.stoppedAtPage} / {reading.book.pageCount}
                            </Chip>
                            {endedOn !== null && <Chip>le {endedOn}</Chip>}
                        </>
                    )}
                    {reading.status === 'to_read' && <Chip>{reading.book.pageCount} pages</Chip>}
                </>
            }
            footer={
                reading.status === 'reading' ? (
                    <div className="reading-progress">
                        <ProgressBar
                            value={reading.currentPage ?? 0}
                            max={reading.book.pageCount}
                            label={`Page ${reading.currentPage ?? 0} sur ${reading.book.pageCount}`}
                        />
                        <span className="reading-progress-count">{progressOf(reading)}</span>
                    </div>
                ) : undefined
            }
            actions={
                <>
                    {reading.status === 'to_read' && (
                        <IconButton icon={Play} label="Commencer" subject={title} disabled={busy} onClick={() => start.mutate(reading.id)} />
                    )}
                    {reading.status === 'reading' && (
                        <IconButton icon={Pencil} label="Noter la page" subject={title} onClick={() => onNotePage(reading)} />
                    )}
                    {isOpen && (
                        <>
                            <IconButton icon={Check} label="Terminer" subject={title} variant="primary" disabled={busy} onClick={() => finish.mutate(reading.id)} />
                            <IconButton icon={Ban} label="Abandonner" subject={title} disabled={busy} onClick={() => onAbandon(reading)} />
                        </>
                    )}
                    <IconButton icon={Eye} label="Consulter" subject={title} onClick={() => onView(reading)} />
                </>
            }
        />
    )
}
