import { useState } from 'react'
import type { Edition, Reading } from '../../api/types'
import { Button, Form, FormActions, NumberField, useViolations } from '../../components'
import { useAbandonReading, useUpdateReadingPage } from './queries'
import { parsePage } from './readingFormat'

interface PageFormProps {
    reading: Reading
    /** The edition owned: its pages bound the page. */
    edition: Edition
    /**
     * « page »: where the person is, from 0 to the last page. « abandon »: where it stopped, from 1
     * to the page before the last — which ends the reading, and earns.
     */
    purpose: 'page' | 'abandon'
    onDone: () => void
}

/**
 * One page of the book, for either use. It opens on the page the person is at: the same quantity
 * measured again, not a guess (frontend-conventions §4) — and on the stopping page, to correct it.
 */
export function PageForm({ reading, edition, purpose, onDone }: PageFormProps) {
    const update = useUpdateReadingPage()
    const abandon = useAbandonReading()
    const mutation = purpose === 'page' ? update : abandon
    const opening = reading.stoppedAtPage ?? reading.currentPage
    const [page, setPage] = useState(opening === null ? '' : String(opening))
    const violations = useViolations(mutation.error)
    const field = purpose === 'page' ? 'currentPage' : 'stoppedAtPage'
    const verb = purpose === 'page' ? 'Enregistrer' : 'Abandonner'

    const submit = async () => {
        try {
            await mutation.mutateAsync({ id: reading.id, page: parsePage(page) })
            onDone()
        } catch {
            // The violations are on the mutation, and the field below reads them.
        }
    }

    return (
        <Form onSubmit={submit}>
            <NumberField
                label={purpose === 'page' ? `Page actuelle, sur ${edition.pageCount}` : `Page où tu t’es arrêté, sur ${edition.pageCount}`}
                isMandatory
                errors={[...violations.for(field), ...violations.for('status')]}
                value={page}
                min={purpose === 'page' ? 0 : 1}
                max={purpose === 'page' ? edition.pageCount : edition.pageCount - 1}
                onChange={setPage}
                autoFocus
            />

            <FormActions>
                <Button variant="quiet" onClick={onDone}>
                    Annuler
                </Button>
                <Button variant={purpose === 'page' ? 'primary' : 'danger'} submit disabled={mutation.isPending}>
                    {mutation.isPending ? `${verb}…` : verb}
                </Button>
            </FormActions>
        </Form>
    )
}
