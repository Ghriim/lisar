import { useState } from 'react'
import type { ReadingStatus, UserBook } from '../../api/types'
import { Alert, Button, ChoiceField, Form, FormActions, useViolations } from '../../components'
import { useCreateReading } from './queries'
import { STATUS_LABELS } from './readingFormat'

interface ReadAgainFormProps {
    userBook: UserBook
    onDone: () => void
}

const STARTS: ReadingStatus[] = ['to_read', 'reading']

/** Reading a book of the library again: a new reading, « À lire » or « En cours » — nothing chosen until the person chooses. */
export function ReadAgainForm({ userBook, onDone }: ReadAgainFormProps) {
    const [status, setStatus] = useState<ReadingStatus | null>(null)
    const create = useCreateReading()
    const violations = useViolations(create.error)

    const submit = async () => {
        if (status === null) {
            return
        }
        try {
            await create.mutateAsync({ userBookId: userBook.id, status })
            onDone()
        } catch {
            // The violations are on the mutation, and the fields below read them.
        }
    }

    return (
        <Form onSubmit={submit}>
            <ChoiceField<ReadingStatus>
                label="Où le ranger"
                isMandatory
                errors={[...violations.for('status'), ...violations.for('id')]}
                choices={STARTS.map((start) => ({ value: start, label: STATUS_LABELS[start] }))}
                chosen={status === null ? [] : [status]}
                onToggle={(start) => setStatus(status === start ? null : start)}
            />

            {violations.isGeneral && <Alert>Le System n’a pas pu l’ajouter. Réessaie dans un instant.</Alert>}

            <FormActions>
                <Button variant="quiet" onClick={onDone}>
                    Annuler
                </Button>
                <Button submit disabled={create.isPending || status === null}>
                    {create.isPending ? 'Relire…' : 'Relire'}
                </Button>
            </FormActions>
        </Form>
    )
}
