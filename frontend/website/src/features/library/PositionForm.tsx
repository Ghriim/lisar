import { useState } from 'react'
import type { Edition, Reading } from '../../api/types'
import { Button, DurationField, Form, FormActions, NumberField, useViolations } from '../../components'
import { useAbandonReading, useUpdateReadingPosition } from './queries'
import { formatPosition, lengthOf, parseMinutes, parsePage, positionText } from './readingFormat'

interface PositionFormProps {
    reading: Reading
    /** The edition it is read in: its unit — pages, or minutes in audio — and its end bound the position. */
    edition: Edition
    /**
     * « position »: where the person is, from 0 to the end. « abandon »: where it stopped, before the
     * end — which ends the reading, and earns.
     */
    purpose: 'position' | 'abandon'
    onDone: () => void
}

/**
 * Where the person is in the book, for either use: a page on paper, a time heard — « 3:20 » — in
 * audio. It opens where the person is: the same quantity measured again, not a guess
 * (frontend-conventions §4) — and on the stopping point, to correct it.
 */
export function PositionForm({ reading, edition, purpose, onDone }: PositionFormProps) {
    const update = useUpdateReadingPosition()
    const abandon = useAbandonReading()
    const mutation = purpose === 'position' ? update : abandon
    const isAudio = edition.format === 'audio'
    const [value, setValue] = useState(positionText(reading.stoppedAtPosition ?? reading.currentPosition, edition))
    const violations = useViolations(mutation.error)
    const field = purpose === 'position' ? 'currentPosition' : 'stoppedAtPosition'
    const verb = purpose === 'position' ? 'Enregistrer' : 'Abandonner'
    const end = formatPosition(lengthOf(edition), edition)
    const errors = [...violations.for(field), ...violations.for('status')]

    const submit = async () => {
        const position = isAudio ? parseMinutes(value) : parsePage(value)
        try {
            await mutation.mutateAsync({ id: reading.id, position: position === null || Number.isNaN(position) ? null : position })
            onDone()
        } catch {
            // The violations are on the mutation, and the field below reads them.
        }
    }

    return (
        <Form onSubmit={submit}>
            {isAudio ? (
                <DurationField
                    label={purpose === 'position' ? `Temps écouté, sur ${end}` : `Où tu t’es arrêté, sur ${end}`}
                    isMandatory
                    errors={errors}
                    value={value}
                    placeholder="3:20"
                    onChange={setValue}
                    autoFocus
                />
            ) : (
                <NumberField
                    label={purpose === 'position' ? `Page actuelle, sur ${end}` : `Page où tu t’es arrêté, sur ${end}`}
                    isMandatory
                    errors={errors}
                    value={value}
                    min={purpose === 'position' ? 0 : 1}
                    max={purpose === 'position' ? lengthOf(edition) : lengthOf(edition) - 1}
                    onChange={setValue}
                    autoFocus
                />
            )}

            <FormActions>
                <Button variant="quiet" onClick={onDone}>
                    Annuler
                </Button>
                <Button variant={purpose === 'position' ? 'primary' : 'danger'} submit disabled={mutation.isPending}>
                    {mutation.isPending ? `${verb}…` : verb}
                </Button>
            </FormActions>
        </Form>
    )
}
