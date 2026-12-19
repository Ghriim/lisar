import { useState } from 'react'
import type { Reading, ReadingStatus } from '../../api/types'
import { Alert, Button, ChoiceField, EmptyState, Form, FormActions, Loader, TextField, useViolations } from '../../components'
import { useBooks, useCreateReading } from './queries'
import { STATUS_LABELS } from './readingFormat'

interface AddBookFormProps {
    /** The library as it stands: a book still open in it says so, and is not picked again. */
    readings: Reading[]
    onDone: () => void
}

const STARTS: ReadingStatus[] = ['to_read', 'reading']

/**
 * A book of the catalogue, searched by title or author, and where it goes — « À lire » or « En
 * cours ». Neither is chosen until the person chooses (frontend-conventions §4).
 */
export function AddBookForm({ readings, onDone }: AddBookFormProps) {
    const [search, setSearch] = useState('')
    const [bookId, setBookId] = useState<number | null>(null)
    const [status, setStatus] = useState<ReadingStatus | null>(null)
    const books = useBooks(search)
    const create = useCreateReading()
    const violations = useViolations(create.error)

    const openByBook = new Map(
        readings.filter((reading) => reading.status === 'to_read' || reading.status === 'reading').map((reading) => [reading.book.id, reading.status]),
    )
    const found = books.data?.items ?? []

    const submit = async () => {
        if (bookId === null || status === null) {
            return
        }
        try {
            await create.mutateAsync({ bookId, status })
            onDone()
        } catch {
            // The violations are on the mutation, and the fields below read them.
        }
    }

    return (
        <Form onSubmit={submit}>
            <TextField label="Chercher" value={search} placeholder="Un titre, un auteur…" autoFocus onChange={setSearch} />

            {/* What scrolls, in its fixed-height window: the search above and the buttons below stay put. */}
            <div className="modal-scroll">
                <ChoiceField<number>
                    label="Livre"
                    isMandatory
                    errors={violations.for('bookId')}
                    choices={found.map((book) => {
                        const open = openByBook.get(book.id)

                        return {
                            value: book.id,
                            label: `${book.title} · ${book.author}${open === undefined ? '' : ` — déjà ${STATUS_LABELS[open].toLowerCase()}`}`,
                        }
                    })}
                    chosen={bookId === null ? [] : [bookId]}
                    onToggle={(id) => {
                        if (!openByBook.has(id)) {
                            setBookId(bookId === id ? null : id)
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
                <Button submit disabled={create.isPending || bookId === null || status === null}>
                    {create.isPending ? 'Ajouter…' : 'Ajouter'}
                </Button>
            </FormActions>
        </Form>
    )
}
