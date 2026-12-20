import { useState } from 'react'
import type { ReadingStatus, UserBook } from '../../api/types'
import { Alert, Button, ChoiceField, EmptyState, Form, FormActions, Loader, TextField, useViolations } from '../../components'
import { useBooks, useCreateUserBook } from './queries'
import { authorsOf, communityRatingOf, editionLabel, STATUS_LABELS } from './readingFormat'

interface AddBookFormProps {
    /** The library as it stands: a book already in it says so, and is not picked again. */
    library: UserBook[]
    onDone: () => void
}

const STARTS: ReadingStatus[] = ['to_read', 'reading', 'wishlist']

/**
 * A book of the catalogue, searched by title, author or ISBN, the edition the person owns, and
 * where it goes — « À lire », « En cours », or « Envie » for a book wanted, not had yet, in the
 * edition aimed at. None is chosen until the person chooses
 * (frontend-conventions §4), even a book's only edition.
 */
export function AddBookForm({ library, onDone }: AddBookFormProps) {
    const [search, setSearch] = useState('')
    const [bookId, setBookId] = useState<number | null>(null)
    const [editionId, setEditionId] = useState<number | null>(null)
    const [status, setStatus] = useState<ReadingStatus | null>(null)
    const books = useBooks(search)
    const create = useCreateUserBook()
    const violations = useViolations(create.error)

    const inLibrary = new Set(library.map((userBook) => userBook.book.id))
    const found = books.data?.items ?? []
    const chosenBook = found.find((book) => book.id === bookId)

    const submit = async () => {
        if (bookId === null || editionId === null || status === null) {
            return
        }
        try {
            await create.mutateAsync({ bookId, editionId, status })
            onDone()
        } catch {
            // The violations are on the mutation, and the fields below read them.
        }
    }

    return (
        <Form onSubmit={submit}>
            <TextField label="Chercher" value={search} placeholder="Un titre, un auteur, un narrateur, un ISBN…" autoFocus onChange={setSearch} />

            {/* What scrolls, in its fixed-height window: the search above and the buttons below stay put. */}
            <div className="modal-scroll">
                <ChoiceField<number>
                    label="Livre"
                    isMandatory
                    errors={violations.for('bookId')}
                    choices={found.map((book) => ({
                        value: book.id,
                        label: `${book.title} · ${authorsOf(book)}${book.ratingAverage !== null ? ` · ★ ${communityRatingOf(book)}` : ''}${inLibrary.has(book.id) ? ' — déjà dans ta bibliothèque' : ''}`,
                    }))}
                    chosen={bookId === null ? [] : [bookId]}
                    onToggle={(id) => {
                        if (!inLibrary.has(id)) {
                            setBookId(bookId === id ? null : id)
                            setEditionId(null)
                        }
                    }}
                    empty={books.isPending ? <Loader /> : <EmptyState>Aucun livre ne correspond.</EmptyState>}
                />
                {books.data !== undefined && books.data.total > found.length && (
                    <p className="tracker-note">
                        {found.length} livres sur {books.data.total} : précise ta recherche.
                    </p>
                )}
            </div>

            {chosenBook !== undefined && (
                <ChoiceField<number>
                    label="Ton édition"
                    isMandatory
                    errors={violations.for('editionId')}
                    choices={chosenBook.editions.map((edition) => ({ value: edition.id, label: editionLabel(edition) }))}
                    chosen={editionId === null ? [] : [editionId]}
                    onToggle={(id) => setEditionId(editionId === id ? null : id)}
                />
            )}

            <ChoiceField<ReadingStatus>
                label="Où le ranger"
                isMandatory
                errors={violations.for('status')}
                choices={STARTS.map((start) => ({ value: start, label: STATUS_LABELS[start] }))}
                chosen={status === null ? [] : [status]}
                onToggle={(start) => setStatus(status === start ? null : start)}
            />

            {violations.isGeneral && <Alert>Le System n’a pas pu l’ajouter. Réessaie dans un instant.</Alert>}

            <FormActions>
                <Button variant="quiet" onClick={onDone}>
                    Annuler
                </Button>
                <Button submit disabled={create.isPending || bookId === null || editionId === null || status === null}>
                    {create.isPending ? 'Ajouter…' : 'Ajouter'}
                </Button>
            </FormActions>
        </Form>
    )
}
