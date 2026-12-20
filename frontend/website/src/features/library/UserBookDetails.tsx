import { Ban, BookMinus, Check, PackageCheck, Pencil, Play, Repeat, RotateCcw, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { ApiError } from '../../api/client'
import type { Edition, Reading, UserBook } from '../../api/types'
import { humanise } from '../../api/violations'
import { Alert, Chip, ConfirmDialog, DefinitionList, IconButton, ListItem, Modal, ProgressBar, Row, Stack, SystemPanel } from '../../components'
import { BookCover } from './BookCover'
import { PositionForm } from './PositionForm'
import { useAcquireReading, useCreateReading, useDeleteReading, useDeleteUserBook, useFinishReading, useReopenReading, useStartReading } from './queries'
import { ShelfPicker } from './ShelfPicker'
import { ReadingEditionForm } from './ReadingEditionForm'
import { UserBookForm } from './UserBookForm'
import {
    authorsOf,
    currentEdition,
    editionsRead,
    collectionOf,
    communityRatingOf,
    editionOf,
    experienceEarned,
    experienceToEarn,
    formatDate,
    formatExperience,
    formatLength,
    formatPosition,
    isInHand,
    isOpen,
    lengthOf,
    narratorsOf,
    progressOf,
    secondaryGenresOf,
    seriesOf,
    STATUS_LABELS,
} from './readingFormat'

interface UserBookDetailsProps {
    userBook: UserBook
    /** Once the book is out of the library: there is nothing left to show. */
    onRemoved: () => void
}

/** What is waiting for confirmation, if anything. */
type Confirming = { kind: 'book' } | { kind: 'reading'; reading: Reading }

/** What is open over the page, if anything. */
type Window = { kind: 'position'; reading: Reading } | { kind: 'abandon'; reading: Reading } | { kind: 'edition'; reading: Reading } | { kind: 'evaluate' }

/**
 * Everything about a book of the library, and everything done with it — the list only leads here.
 * Four cards, each with its own actions:
 *
 * - « Résumé »: the cover on the left and, on its right, the title large, the book's own fields —
 *   its summary under the readers' rating —,
 *   then what its ended readings earned and what its open one can; « Retirer de la bibliothèque »
 *   at its heading, which asks first;
 * - the editions the person has, each one a reading of theirs is in — the current one, the open
 *   reading's or else the latest's, first and marked « Actuelle » —, each with how many readings,
 *   its length, collection, in audio its narrators and ASIN, its ISBN; « Modifier » at the card's
 *   heading, while a reading is open, changes that reading's;
 * - the reading card: the evaluation — the person's rating, their review if they wrote one —,
 *   « Noter » at its heading; then the reading sessions, the latest first, « Relire » at their
 *   heading — a new one « En cours », today —, each line with its own actions: the open one had,
 *   started, noted, finished or given up on, its progress bar under it; an ended one reopened;
 *   any but the last deleted;
 * - the shelves.
 */
export function UserBookDetails({ userBook, onRemoved }: UserBookDetailsProps) {
    const acquire = useAcquireReading()
    const start = useStartReading()
    const finish = useFinishReading()
    const readAgain = useCreateReading()
    const reopen = useReopenReading()
    const removeReading = useDeleteReading()
    const removeBook = useDeleteUserBook()
    const [confirming, setConfirming] = useState<Confirming | null>(null)
    const [open, setOpen] = useState<Window | null>(null)
    const close = () => setOpen(null)
    const { book } = userBook
    const edition = currentEdition(userBook)
    const openReading = userBook.readings.find(isOpen) ?? null
    const owned = editionsRead(userBook)
    const title = book.title
    const statusFailure = [acquire.error, start.error, finish.error].find((one) => one !== null)
    const idFailure = [readAgain.error, reopen.error, removeReading.error, removeBook.error].find((one) => one !== null)
    const error =
        statusFailure instanceof ApiError
            ? humanise(statusFailure.violationsFor('status')[0] ?? statusFailure.code ?? 'action_failed')
            : idFailure instanceof ApiError
              ? humanise(idFailure.violationsFor('id')[0] ?? idFailure.code ?? 'action_failed')
              : null
    const busy = acquire.isPending || start.isPending || finish.isPending
    const anyOpen = userBook.readings.some(isOpen)
    const earned = experienceEarned(userBook)
    const toEarn = experienceToEarn(userBook)

    return (
        <>
            <SystemPanel
                title="Résumé"
                actions={<IconButton icon={BookMinus} label="Retirer de la bibliothèque" subject={title} variant="danger" onClick={() => setConfirming({ kind: 'book' })} />}
            >
                <div className="book-sheet">
                    <BookCover edition={edition} large />
                    <div className="book-sheet-body">
                        <h1 className="book-title">{title}</h1>

                        <DefinitionList
                            items={[
                                { label: book.authors.length > 1 ? 'Auteurs' : 'Auteur', value: authorsOf(book), placeholder: 'Auteur inconnu' },
                                { label: 'Note des lecteurs', value: communityRatingOf(book), placeholder: 'Pas encore noté' },
                                { label: 'Résumé', value: book.summary, placeholder: 'Pas de résumé' },
                                { label: 'Genre', value: book.primaryGenre?.name, placeholder: 'Genre inconnu', width: 'half' },
                                { label: book.secondaryGenres.length > 1 ? 'Autres genres' : 'Autre genre', value: secondaryGenresOf(book), placeholder: 'Aucun', width: 'half' },
                                { label: 'Saga', value: seriesOf(book), placeholder: 'Hors saga', width: 'half' },
                                { label: 'Ajouté le', value: formatDate(userBook.createdAt), placeholder: '—', width: 'half' },
                            ]}
                        />

                        {(earned !== null || toEarn !== null) && (
                            <Row>
                                {earned !== null && <Chip tone="xp">Rapporté {formatExperience(earned)}</Chip>}
                                {toEarn !== null && <Chip tone="xp">À gagner {formatExperience(toEarn)}</Chip>}
                            </Row>
                        )}
                    </div>
                </div>
            </SystemPanel>

            <SystemPanel
                title={owned.length > 1 ? `Éditions · ${owned.length}` : 'Édition'}
                actions={
                    openReading !== null ? (
                        <IconButton icon={Pencil} label="Modifier" subject={`l’édition de ta lecture de « ${title} »`} onClick={() => setOpen({ kind: 'edition', reading: openReading })} />
                    ) : undefined
                }
            >
                {owned.map(({ edition: one, readingCount }) => (
                    <section key={one.id} className="list-group" aria-label={editionHeading(one)}>
                        <div className="list-group-head">
                            <h2 className="list-group-heading">{editionHeading(one)}</h2>
                            <Row>
                                {one.id === edition.id && <Chip tone="filled">Actuelle</Chip>}
                                <Chip>{readingCount > 1 ? `${readingCount} lectures` : '1 lecture'}</Chip>
                            </Row>
                        </div>
                        <DefinitionList
                            items={[
                                { label: one.format === 'audio' ? 'Durée' : 'Pages', value: formatPosition(lengthOf(one), one), placeholder: '—', width: 'half' },
                                { label: 'Collection', value: collectionOf(one), placeholder: 'Hors collection', width: 'half' },
                                ...(one.format === 'audio'
                                    ? [
                                          { label: one.narrators.length > 1 ? 'Narrateurs' : 'Narrateur', value: narratorsOf(one), placeholder: 'Narrateur inconnu', width: 'half' as const },
                                          { label: 'ASIN', value: one.asin, placeholder: 'Sans ASIN', width: 'half' as const },
                                      ]
                                    : []),
                                { label: 'ISBN', value: one.isbn, placeholder: 'Sans ISBN', width: 'half' },
                            ]}
                        />
                    </section>
                ))}
            </SystemPanel>

            <SystemPanel title="Lecture">
                <section className="list-group" aria-label="Évaluation">
                    <div className="list-group-head">
                        <h2 className="list-group-heading">Évaluation</h2>
                        <IconButton icon={Pencil} label="Noter" subject={title} onClick={() => setOpen({ kind: 'evaluate' })} />
                    </div>
                    <DefinitionList
                        items={[
                            { label: 'Ma note', value: userBook.rating === null ? null : `${userBook.rating} / 10`, placeholder: 'Pas notée' },
                            ...(userBook.review === null || userBook.review === '' ? [] : [{ label: 'Critique', value: userBook.review, placeholder: '' }]),
                        ]}
                    />
                </section>

                <section className="list-group" aria-label="Sessions de lecture">
                    <div className="list-group-head">
                        <h2 className="list-group-heading">{userBook.readings.length > 1 ? `Sessions de lecture · ${userBook.readings.length}` : 'Session de lecture'}</h2>
                        {!anyOpen && (
                            <IconButton icon={Repeat} label="Relire" subject={title} variant="primary" disabled={readAgain.isPending} onClick={() => readAgain.mutate(userBook.id)} />
                        )}
                    </div>
                    <Stack>
                        {userBook.readings.map((reading) => {
                            const readIn = editionOf(reading, userBook)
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
                                                    Arrêté {readIn.format === 'audio' ? 'à' : 'p.'} {formatPosition(reading.stoppedAtPosition ?? 0, readIn)} /{' '}
                                                    {formatPosition(lengthOf(readIn), readIn)}
                                                </Chip>
                                            )}
                                            {(reading.status === 'to_read' || reading.status === 'wishlist') && <Chip>{formatLength(readIn)}</Chip>}
                                            {readIn.id !== edition.id && <Chip>{readIn.format === 'audio' ? 'En audio' : 'Sur papier'}</Chip>}
                                        </>
                                    }
                                    footer={reading.status === 'reading' ? <ReadingProgress reading={reading} edition={readIn} /> : undefined}
                                    actions={
                                        <>
                                            {reading.status === 'wishlist' && (
                                                <IconButton icon={PackageCheck} label="Je l’ai" subject={label} variant="primary" disabled={busy} onClick={() => acquire.mutate(reading.id)} />
                                            )}
                                            {(reading.status === 'to_read' || reading.status === 'wishlist') && (
                                                <IconButton icon={Play} label="Commencer" subject={label} disabled={busy} onClick={() => start.mutate(reading.id)} />
                                            )}
                                            {reading.status === 'reading' && (
                                                <IconButton
                                                    icon={Pencil}
                                                    label={readIn.format === 'audio' ? 'Noter le temps écouté' : 'Noter la page'}
                                                    subject={label}
                                                    onClick={() => setOpen({ kind: 'position', reading })}
                                                />
                                            )}
                                            {isInHand(reading) && (
                                                <>
                                                    <IconButton icon={Check} label="Terminer" subject={label} variant="primary" disabled={busy} onClick={() => finish.mutate(reading.id)} />
                                                    <IconButton icon={Ban} label="Abandonner" subject={label} disabled={busy} onClick={() => setOpen({ kind: 'abandon', reading })} />
                                                </>
                                            )}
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
                    </Stack>
                </section>
            </SystemPanel>

            <SystemPanel title="Étagères">
                <ShelfPicker userBook={userBook} />
            </SystemPanel>

            {error !== null && <Alert>{error}</Alert>}

            {confirming?.kind === 'book' && (
                <ConfirmDialog
                    title="Retirer de la bibliothèque"
                    question={`« ${title} » quitte ta bibliothèque et ses étagères avec ses lectures, sa note et sa critique ; l’expérience qu’elles t’ont rapportée t’est reprise.`}
                    confirmLabel="Retirer"
                    onCancel={() => setConfirming(null)}
                    onConfirm={() => removeBook.mutate(userBook.id, { onSuccess: onRemoved })}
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

            {open?.kind === 'position' && (
                <Modal title={`Où en es-tu · ${title}`} onClose={close}>
                    <PositionForm reading={open.reading} edition={editionOf(open.reading, userBook)} purpose="position" onDone={close} />
                </Modal>
            )}
            {open?.kind === 'abandon' && (
                <Modal title={`Abandonner · ${title}`} onClose={close}>
                    <PositionForm reading={open.reading} edition={editionOf(open.reading, userBook)} purpose="abandon" onDone={close} />
                </Modal>
            )}
            {open?.kind === 'edition' && (
                <Modal title={`Changer d’édition · ${title}`} onClose={close}>
                    <ReadingEditionForm userBook={userBook} reading={open.reading} onDone={close} />
                </Modal>
            )}
            {open?.kind === 'evaluate' && (
                <Modal title={`Noter · ${title}`} onClose={close}>
                    <UserBookForm userBook={userBook} onDone={close} />
                </Modal>
            )}
        </>
    )
}

/** A reading under way: the bar, then « 120 / 300 pages » — « 3 h 20 / 12 h 30 » in audio. */
function ReadingProgress({ reading, edition }: { reading: Reading; edition: Edition }) {
    return (
        <div className="reading-progress">
            <ProgressBar
                value={reading.currentPosition ?? 0}
                max={lengthOf(edition)}
                label={
                    edition.format === 'audio'
                        ? `${formatPosition(reading.currentPosition ?? 0, edition)} écoutées sur ${formatPosition(lengthOf(edition), edition)}`
                        : `Page ${reading.currentPosition ?? 0} sur ${lengthOf(edition)}`
                }
            />
            <span className="reading-progress-count">{progressOf(reading, edition)}</span>
        </div>
    )
}

/** « Papier · Robert Laffont », « Audio · Audiolib »: what tells one edition from another at a glance. */
function editionHeading(edition: Edition): string {
    return `${edition.format === 'audio' ? 'Audio' : 'Papier'} · ${edition.publisher?.name ?? 'Éditeur inconnu'}`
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
