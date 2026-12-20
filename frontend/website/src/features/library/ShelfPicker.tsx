import { Plus } from 'lucide-react'
import { useState } from 'react'
import type { UserBook } from '../../api/types'
import { Alert, Button, ChoiceField, EmptyState, Loader, Row, TextField, useViolations } from '../../components'
import { useCreateShelf, useShelves, useUpdateUserBookShelves } from './queries'

interface ShelfPickerProps {
    userBook: UserBook
}

/**
 * The person's shelves, the ones the book is on lit: a click puts it on or takes it off at once.
 * A new shelf is created from here too, and the book put on it straight away.
 */
export function ShelfPicker({ userBook }: ShelfPickerProps) {
    const shelves = useShelves()
    const shelve = useUpdateUserBookShelves()
    const create = useCreateShelf()
    const [name, setName] = useState('')
    const chosen = userBook.shelves.map((shelf) => shelf.id)
    const createViolations = useViolations(create.error)
    const shelveViolations = useViolations(shelve.error)

    const toggle = (id: number) => {
        shelve.mutate({ id: userBook.id, shelfIds: chosen.includes(id) ? chosen.filter((one) => one !== id) : [...chosen, id] })
    }

    const createAndShelve = async () => {
        try {
            const shelf = await create.mutateAsync(name)
            setName('')
            shelve.mutate({ id: userBook.id, shelfIds: [...chosen, shelf.id] })
        } catch {
            // The violations are on the mutation, and the field below reads them.
        }
    }

    return (
        <>
            <ChoiceField<number>
                label="Ses étagères"
                errors={shelveViolations.for('shelfIds')}
                disabled={shelve.isPending}
                choices={(shelves.data ?? []).map((shelf) => ({ value: shelf.id, label: shelf.name }))}
                chosen={chosen}
                onToggle={toggle}
                empty={shelves.isPending ? <Loader /> : <EmptyState>Aucune étagère pour l’instant : crée la première.</EmptyState>}
            />
            <Row>
                <TextField label="Nouvelle étagère" value={name} placeholder="Vacances 2027, Prêtés à Julie…" maxLength={50} errors={createViolations.for('name')} onChange={setName} />
                <Button icon={Plus} variant="secondary" disabled={create.isPending || name.trim() === ''} onClick={() => void createAndShelve()}>
                    {create.isPending ? 'Créer…' : 'Créer'}
                </Button>
            </Row>
            {(createViolations.isGeneral || shelveViolations.isGeneral) && <Alert>Le System n’a pas pu ranger ce livre. Réessaie dans un instant.</Alert>}
        </>
    )
}
