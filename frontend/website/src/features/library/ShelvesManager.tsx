import { Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import type { Shelf, UserBook } from '../../api/types'
import { Alert, Button, ConfirmDialog, EmptyState, IconButton, ListItem, Loader, Row, Stack, TextField, useViolations } from '../../components'
import { useCreateShelf, useDeleteShelf, useShelves, useUpdateShelf } from './queries'

interface ShelvesManagerProps {
    /** The whole library, to count each shelf's books. */
    library: UserBook[]
}

/** « 3 livres », « 1 livre », « Vide ». */
function countLabel(count: number): string {
    if (count === 0) {
        return 'Vide'
    }

    return count > 1 ? `${count} livres` : '1 livre'
}

/**
 * The person's shelves, by name, each with how many books it holds: create one, rename one, delete
 * one — which asks first, and takes no book out of the library.
 */
export function ShelvesManager({ library }: ShelvesManagerProps) {
    const shelves = useShelves()
    const create = useCreateShelf()
    const update = useUpdateShelf()
    const remove = useDeleteShelf()
    const [name, setName] = useState('')
    const [editing, setEditing] = useState<{ id: number; name: string } | null>(null)
    const [deleting, setDeleting] = useState<Shelf | null>(null)
    const createViolations = useViolations(create.error)
    const updateViolations = useViolations(update.error)
    const countOf = (shelf: Shelf) => library.filter((userBook) => userBook.shelves.some((one) => one.id === shelf.id)).length

    const createShelf = async () => {
        try {
            await create.mutateAsync(name)
            setName('')
        } catch {
            // The violations are on the mutation, and the field below reads them.
        }
    }

    const rename = async () => {
        if (editing === null) {
            return
        }
        try {
            await update.mutateAsync(editing)
            setEditing(null)
        } catch {
            // As above.
        }
    }

    return (
        <Stack>
            <Row>
                <TextField label="Nouvelle étagère" value={name} placeholder="Vacances 2027, Prêtés à Julie…" maxLength={50} errors={createViolations.for('name')} onChange={setName} />
                <Button icon={Plus} variant="secondary" disabled={create.isPending || name.trim() === ''} onClick={() => void createShelf()}>
                    {create.isPending ? 'Créer…' : 'Créer'}
                </Button>
            </Row>

            {shelves.isPending && <Loader />}
            {shelves.data?.length === 0 && <EmptyState>Aucune étagère pour l’instant.</EmptyState>}
            {shelves.data?.map((shelf) =>
                editing?.id === shelf.id ? (
                    <Row key={shelf.id}>
                        <TextField
                            label={`Renommer « ${shelf.name} »`}
                            value={editing.name}
                            maxLength={50}
                            autoFocus
                            errors={updateViolations.for('name')}
                            onChange={(value) => setEditing({ id: shelf.id, name: value })}
                        />
                        <Button variant="quiet" onClick={() => setEditing(null)}>
                            Annuler
                        </Button>
                        <Button disabled={update.isPending || editing.name.trim() === ''} onClick={() => void rename()}>
                            {update.isPending ? 'Enregistrer…' : 'Enregistrer'}
                        </Button>
                    </Row>
                ) : (
                    <ListItem
                        key={shelf.id}
                        title={shelf.name}
                        note={countLabel(countOf(shelf))}
                        actions={
                            <>
                                <IconButton icon={Pencil} label="Renommer" subject={shelf.name} onClick={() => setEditing({ id: shelf.id, name: shelf.name })} />
                                <IconButton icon={Trash2} label="Supprimer" subject={shelf.name} variant="danger" onClick={() => setDeleting(shelf)} />
                            </>
                        }
                    />
                ),
            )}

            {(createViolations.isGeneral || updateViolations.isGeneral || remove.isError) && <Alert>Le System n’a pas pu le faire. Réessaie dans un instant.</Alert>}

            {deleting !== null && (
                <ConfirmDialog
                    title="Supprimer cette étagère"
                    question={`L’étagère « ${deleting.name} » est supprimée. Ses livres restent dans ta bibliothèque.`}
                    confirmLabel="Supprimer"
                    onCancel={() => setDeleting(null)}
                    onConfirm={() => remove.mutate(deleting.id, { onSuccess: () => setDeleting(null) })}
                />
            )}
        </Stack>
    )
}
