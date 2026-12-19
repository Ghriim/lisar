import { BookMinus, Pencil, Repeat, RotateCcw, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { ApiError } from '../../api/client'
import type { Reading, UserBook } from '../../api/types'
import { humanise } from '../../api/violations'
import { Alert, Chip, ConfirmDialog, DefinitionList, IconButton, ListItem, Row, SectionHeading, Stack } from '../../components'
import { useDeleteReading, useDeleteUserBook, useReopenReading } from './queries'
import { authorsOf, formatDate, formatExperience, isOpen, STATUS_LABELS } from './readingFormat'

interface UserBookDetailsProps {
    userBook: UserBook
    /** Opens the window that changes the edition, the rating, the review. */
    onEdit: () => void
    /** Opens the window that reads the book again. */
    onReadAgain: () => void
    onDone: () => void
}

/** What is waiting for confirmation, if anything. */
type Confirming = { kind: 'book' } | { kind: 'reading'; reading: Reading }

/**
 * Everything about a book of the library, filled in or not, and its readings, the latest first.
 * From here: change the edition, rate and review it; read it again once its readings are ended;
 * reopen or delete a reading — not the last, which goes with the book —; take the book out of the
 * library, which asks first.
 */
export function UserBookDetails({ userBook, onEdit, onReadAgain, onDone }: UserBookDetailsProps) {
    const reopen = useReopenReading()
    const removeReading = useDeleteReading()
    const removeBook = useDeleteUserBook()
    const [confirming, setConfirming] = useState<Confirming | null>(null)
    const { book, edition } = userBook
    const title = book.title
    const failure = [reopen.error, removeReading.error, removeBook.error].find((one) => one !== null)
    const error = failure instanceof ApiError ? humanise(failure.violationsFor('id')[0] ?? failure.code ?? 'action_failed') : null
    const anyOpen = userBook.readings.some(isOpen)

    return (
        <Stack>
            <DefinitionList
                items={[
                    { label: book.authors.length > 1 ? 'Auteurs' : 'Auteur', value: authorsOf(book), placeholder: 'Auteur inconnu' },
                    { label: 'Éditeur', value: edition.publisher?.name, placeholder: 'Éditeur inconnu', width: 'half' },
                    { label: 'Pages', value: edition.pageCount, placeholder: '—', width: 'quarter' },
                    { label: 'Note', value: userBook.rating === null ? null : `${userBook.rating} / 10`, placeholder: 'Pas notée', width: 'quarter' },
                    { label: 'ISBN', value: edition.isbn, placeholder: 'Sans ISBN', width: 'half' },
                    { label: 'Ajouté le', value: formatDate(userBook.createdAt), placeholder: '—', width: 'half' },
                    { label: 'Critique', value: userBook.review, placeholder: 'Pas de critique' },
                ]}
            />

            <Row>
                <IconButton icon={Pencil} label="Modifier" subject={title} onClick={onEdit} />
                {!anyOpen && <IconButton icon={Repeat} label="Relire" subject={title} variant="primary" onClick={onReadAgain} />}
                <IconButton icon={BookMinus} label="Retirer de la bibliothèque" subject={title} variant="danger" onClick={() => setConfirming({ kind: 'book' })} />
            </Row>

            <SectionHeading id="user-book-readings" title={userBook.readings.length > 1 ? `Lectures · ${userBook.readings.length}` : 'Lecture'} />
            {userBook.readings.map((reading) => {
                const ended = !isOpen(reading)
                const label = `la lecture du ${formatDate(reading.startedAt ?? reading.createdAt) ?? '—'}`

                return (
                    <ListItem
                        key={reading.id}
                        title={STATUS_LABELS[reading.status]}
                        note={readingDates(reading)}
                        meta={
                            <>
                                <Chip tone="xp">{formatExperience(reading.experience)}</Chip>
                                {reading.status === 'abandoned' && (
                                    <Chip>
                                        Arrêté p. {reading.stoppedAtPage} / {edition.pageCount}
                                    </Chip>
                                )}
                                {reading.status === 'reading' && reading.currentPage !== null && <Chip>Page {reading.currentPage}</Chip>}
                            </>
                        }
                        actions={
                            <>
                                {ended && (
                                    <IconButton
                                        icon={RotateCcw}
                                        label="Rouvrir"
                                        subject={label}
                                        disabled={reopen.isPending || anyOpen}
                                        onClick={() => reopen.mutate(reading.id)}
                                    />
                                )}
                                {userBook.readings.length > 1 && (
                                    <IconButton icon={Trash2} label="Supprimer" subject={label} variant="danger" onClick={() => setConfirming({ kind: 'reading', reading })} />
                                )}
                            </>
                        }
                    />
                )
            })}

            {error !== null && <Alert>{error}</Alert>}

            {confirming?.kind === 'book' && (
                <ConfirmDialog
                    title="Retirer de la bibliothèque"
                    question={`« ${title} » quitte ta bibliothèque avec ses lectures, sa note et sa critique ; l’expérience qu’elles t’ont rapportée t’est reprise.`}
                    confirmLabel="Retirer"
                    onCancel={() => setConfirming(null)}
                    onConfirm={() => removeBook.mutate(userBook.id, { onSuccess: onDone })}
                />
            )}
            {confirming?.kind === 'reading' && (
                <ConfirmDialog
                    title="Supprimer cette lecture"
                    question={`Cette lecture de « ${title} » est supprimée, et l’expérience qu’elle t’a rapportée t’est reprise.`}
                    confirmLabel="Supprimer"
                    onCancel={() => setConfirming(null)}
                    onConfirm={() => removeReading.mutate(confirming.reading.id, { onSuccess: () => setConfirming(null) })}
                />
            )}
        </Stack>
    )
}

/** « Du 1 oct. 2026 au 5 oct. 2026 », or as much of it as there is. */
function readingDates(reading: Reading): string {
    const started = formatDate(reading.startedAt)
    const ended = formatDate(reading.endedAt)
    if (started !== null && ended !== null) {
        return `Du ${started} au ${ended}`
    }
    if (ended !== null) {
        return `Fini le ${ended}`
    }

    return started !== null ? `Commencé le ${started}` : 'Pas encore commencé'
}
