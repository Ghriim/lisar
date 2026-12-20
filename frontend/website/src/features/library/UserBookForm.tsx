import { useState } from 'react'
import type { UserBook } from '../../api/types'
import { Alert, Button, Form, FormActions, NumberField, TextAreaField, useViolations } from '../../components'
import { useUpdateUserBook } from './queries'
import { parsePage } from './readingFormat'

interface UserBookFormProps {
    userBook: UserBook
    onDone: () => void
}

/**
 * What the person says of a book of their library: a rating from 1 to 10 and a review, both
 * optional, sent as a whole. It opens on what is there: correcting, not guessing
 * (frontend-conventions §4). Neither earns anything.
 */
export function UserBookForm({ userBook, onDone }: UserBookFormProps) {
    const [rating, setRating] = useState(userBook.rating === null ? '' : String(userBook.rating))
    const [review, setReview] = useState(userBook.review ?? '')
    const update = useUpdateUserBook()
    const violations = useViolations(update.error)

    const submit = async () => {
        try {
            await update.mutateAsync({
                id: userBook.id,
                changes: { rating: parsePage(rating), review: review.trim() === '' ? null : review },
            })
            onDone()
        } catch {
            // The violations are on the mutation, and the fields below read them.
        }
    }

    return (
        <Form onSubmit={submit}>
            <NumberField label="Note, sur 10" errors={violations.for('rating')} value={rating} min={1} max={10} onChange={setRating} />
            <TextAreaField label="Critique" errors={violations.for('review')} value={review} rows={6} maxLength={20000} onChange={setReview} />

            {violations.isGeneral && <Alert>Le System n’a pas pu l’enregistrer. Réessaie dans un instant.</Alert>}

            <FormActions>
                <Button variant="quiet" onClick={onDone}>
                    Annuler
                </Button>
                <Button submit disabled={update.isPending}>
                    {update.isPending ? 'Enregistrer…' : 'Enregistrer'}
                </Button>
            </FormActions>
        </Form>
    )
}
