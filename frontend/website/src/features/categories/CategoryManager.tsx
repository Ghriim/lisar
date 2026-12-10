import { Pencil, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { ApiError } from '../../api/client'
import type { Category } from '../../api/types'
import { humanise } from '../../api/violations'
import {
    Button,
    ConfirmDialog,
    DataList,
    Form,
    FormActions,
    IconButton,
    ListItem,
    SelectField,
    Stack,
    TextField,
    useViolations,
} from '../../components'
import { STAT_ORDER, statLabel } from '../status/statFormat'
import { CategoryGlyph } from './CategoryGlyph'
import { useCategories, useCreateCategory, useDeleteCategory, useUpdateCategory } from './queries'

/** The six stats, in the status card's order: what a category can feed. */
const STAT_OPTIONS = STAT_ORDER.map(({ stat }) => ({ value: stat, label: statLabel(stat) }))

/**
 * The person's own categories: create, change — its name and the stat it feeds — drop. The common
 * ones are shown alongside, with their stat, so that the list they see here is the list they choose
 * from — but they are not theirs to touch.
 */
export function CategoryManager() {
    const categories = useCategories()
    const create = useCreateCategory()
    const update = useUpdateCategory()
    const remove = useDeleteCategory()

    const [newLabel, setNewLabel] = useState('')
    // No stat is chosen for the person: the field starts empty.
    const [newStat, setNewStat] = useState('')
    const [editing, setEditing] = useState<{ id: number; label: string; stat: string } | null>(null)
    const [confirming, setConfirming] = useState<Category | null>(null)
    // Which row a refused deletion belongs to: the mutation only knows that one failed.
    const [refusedDeletion, setRefusedDeletion] = useState<{ id: number; code: string } | null>(null)

    const creation = useViolations(create.error)
    const rename = useViolations(update.error)

    const all = categories.data ?? []
    const personal = all.filter((category) => category.isPersonal)
    const reference = all.filter((category) => !category.isPersonal)

    const submitNew = async () => {
        try {
            await create.mutateAsync({ label: newLabel, stat: newStat })
            setNewLabel('')
            setNewStat('')
        } catch {
            // The violations are on the mutation, and the field below reads them.
        }
    }

    const submitRename = async () => {
        if (editing === null) {
            return
        }

        try {
            await update.mutateAsync({ id: editing.id, label: editing.label, stat: editing.stat })
            setEditing(null)
        } catch {
            // Same: the field reads them.
        }
    }

    const submitDelete = async (category: Category) => {
        setConfirming(null)
        setRefusedDeletion(null)

        try {
            await remove.mutateAsync(category.id)
        } catch (failure) {
            if (failure instanceof ApiError) {
                setRefusedDeletion({
                    id: category.id,
                    code: failure.violationsFor('id')[0] ?? 'action_failed',
                })
            }
        }
    }

    return (
        <Stack>
            <DataList<Category>
                groups={[{ label: 'À moi', items: personal }]}
                keyOf={(category) => category.id}
                loading={categories.isPending}
                emptyText="Aucune catégorie personnelle."
                renderItem={(category) =>
                    editing?.id === category.id ? (
                        <Form onSubmit={submitRename}>
                            <TextField
                                label="Nom"
                                isMandatory
                                errors={[...rename.for('label'), ...rename.for('id')]}
                                value={editing.label}
                                onChange={(label) => setEditing({ ...editing, label })}
                                autoFocus
                            />

                            <SelectField
                                label="Stat"
                                isMandatory
                                errors={rename.for('stat')}
                                value={editing.stat}
                                onChange={(stat) => setEditing({ ...editing, stat })}
                                placeholder="Choisir une stat"
                                options={STAT_OPTIONS}
                            />

                            <FormActions>
                                <Button variant="quiet" onClick={() => setEditing(null)}>
                                    Annuler
                                </Button>
                                <Button variant="primary" submit disabled={update.isPending}>
                                    Modifier
                                </Button>
                            </FormActions>
                        </Form>
                    ) : (
                        <ListItem
                            title={category.label}
                            note={statLabel(category.stat)}
                            error={
                                refusedDeletion?.id === category.id
                                    ? humanise(refusedDeletion.code)
                                    : null
                            }
                            actions={
                                <>
                                    <IconButton
                                        icon={Pencil}
                                        label="Modifier"
                                        subject={category.label}
                                        disabled={remove.isPending}
                                        onClick={() => setEditing({ id: category.id, label: category.label, stat: category.stat })}
                                    />
                                    <IconButton
                                        icon={Trash2}
                                        variant="danger"
                                        label="Supprimer"
                                        subject={category.label}
                                        disabled={remove.isPending}
                                        onClick={() => setConfirming(category)}
                                    />
                                </>
                            }
                        />
                    )
                }
            />

            {reference.length > 0 && (
                <DataList<Category>
                    groups={[{ label: 'Communes', items: reference }]}
                    keyOf={(category) => category.id}
                    emptyText="Aucune catégorie commune."
                    renderItem={(category) => (
                        <ListItem title={category.label} note={statLabel(category.stat)} icon={<CategoryGlyph category={category} size={22} />} />
                    )}
                />
            )}

            <Form onSubmit={submitNew}>
                <TextField
                    label="Nouvelle catégorie"
                    isMandatory
                    errors={creation.for('label')}
                    value={newLabel}
                    onChange={setNewLabel}
                    placeholder="Sport, Lecture…"
                />

                <SelectField
                    label="Stat"
                    isMandatory
                    errors={creation.for('stat')}
                    value={newStat}
                    onChange={setNewStat}
                    placeholder="Choisir une stat"
                    options={STAT_OPTIONS}
                />

                <FormActions>
                    <Button variant="primary" submit disabled={create.isPending}>
                        Créer
                    </Button>
                </FormActions>
            </Form>

            {confirming !== null && (
                <ConfirmDialog
                    title="Supprimer la catégorie"
                    question={`« ${confirming.label} » sera supprimée. C’est définitif.`}
                    confirmLabel="Supprimer"
                    onCancel={() => setConfirming(null)}
                    onConfirm={() => void submitDelete(confirming)}
                />
            )}
        </Stack>
    )
}
