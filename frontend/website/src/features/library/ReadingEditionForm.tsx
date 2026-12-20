import { useState } from 'react'
import type { Reading, UserBook } from '../../api/types'
import { Alert, Button, ChoiceField, Form, FormActions, useViolations } from '../../components'
import { useUpdateReadingEdition } from './queries'
import { editionLabel } from './readingFormat'

interface ReadingEditionFormProps {
    userBook: UserBook
    /** The open reading: an ended one keeps the edition it was read in. */
    reading: Reading
    onDone: () => void
}

/**
 * The edition an open reading is read in, among the book's. It opens on the current one:
 * correcting, not guessing (frontend-conventions §4). Across formats the position is unsaid again;
 * nothing earned moves.
 */
export function ReadingEditionForm({ userBook, reading, onDone }: ReadingEditionFormProps) {
    const [editionId, setEditionId] = useState<number | null>(reading.editionId)
    const update = useUpdateReadingEdition()
    const violations = useViolations(update.error)

    const submit = async () => {
        if (editionId === null) {
            return
        }
        try {
            await update.mutateAsync({ id: reading.id, editionId })
            onDone()
        } catch {
            // The violations are on the mutation, and the field below reads them.
        }
    }

    return (
        <Form onSubmit={submit}>
            <ChoiceField<number>
                label="Ton édition"
                isMandatory
                errors={[...violations.for('editionId'), ...violations.for('status')]}
                choices={userBook.book.editions.map((edition) => ({ value: edition.id, label: editionLabel(edition) }))}
                chosen={editionId === null ? [] : [editionId]}
                onToggle={(id) => setEditionId(editionId === id ? null : id)}
            />

            {violations.isGeneral && <Alert>Le System n’a pas pu l’enregistrer. Réessaie dans un instant.</Alert>}

            <FormActions>
                <Button variant="quiet" onClick={onDone}>
                    Annuler
                </Button>
                <Button submit disabled={update.isPending || editionId === null}>
                    {update.isPending ? 'Enregistrer…' : 'Enregistrer'}
                </Button>
            </FormActions>
        </Form>
    )
}
