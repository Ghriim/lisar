import { useState } from 'react'
import type { HabitSubscription } from '../api/types'
import { DataList, FormGrid, SelectField, Stack, SystemPanel, TextField } from '../components'
import { HabitCatalogItem } from '../features/habits/HabitCatalogItem'
import { useHabitSubscriptions } from '../features/habits/queries'
import { STAT_ORDER, statLabel } from '../features/status/statFormat'

interface Filters {
    search: string
    /** A category's id, as the select carries it; empty for every category. */
    categoryId: string
    /** A stat code; empty for every stat. */
    stat: string
}

/**
 * Every habit the platform offers, to take one on: searched by name, narrowed to a category and to
 * the stat it feeds — each filter empty, meaning none, until chosen. A kept habit shows its line as
 * on the dashboard, its week and today's tick, its planning and the minus to drop it.
 */
export function HabitsPage() {
    const catalog = useHabitSubscriptions()
    const [filters, setFilters] = useState<Filters>({ search: '', categoryId: '', stat: '' })
    const items = catalog.data ?? []
    const shown = items.filter((item) => matches(item, filters))
    const isFiltered = filters.search.trim() !== '' || filters.categoryId !== '' || filters.stat !== ''

    return (
        <SystemPanel title="Habitudes">
            <Stack>
                <TextField
                    label="Chercher"
                    value={filters.search}
                    onChange={(search) => setFilters({ ...filters, search })}
                    placeholder="Lire, marcher…"
                />
                <FormGrid columns={2}>
                    <SelectField
                        label="Catégorie"
                        value={filters.categoryId}
                        onChange={(categoryId) => setFilters({ ...filters, categoryId })}
                        options={categoriesOf(items)}
                        placeholder="Toutes les catégories"
                    />
                    <SelectField
                        label="Stat"
                        value={filters.stat}
                        onChange={(stat) => setFilters({ ...filters, stat })}
                        options={STAT_ORDER.map(({ stat }) => ({ value: stat, label: statLabel(stat) }))}
                        placeholder="Toutes les stats"
                    />
                </FormGrid>

                <DataList<HabitSubscription>
                    groups={[{ items: shown }]}
                    keyOf={(item) => item.habitId}
                    loading={catalog.isPending}
                    error={catalog.isError ? 'Le System ne répond pas. Réessaie dans un instant.' : null}
                    emptyText={isFiltered ? 'Aucune habitude ne correspond.' : 'Aucune habitude au catalogue pour le moment.'}
                    renderItem={(item) => <HabitCatalogItem item={item} showCategory />}
                />
            </Stack>
        </SystemPanel>
    )
}

/** The categories the catalogue's habits are filed in, each once, by label. */
function categoriesOf(items: HabitSubscription[]): { value: string; label: string }[] {
    const byId = new Map<number, string>()
    for (const item of items) {
        if (item.category !== null) {
            byId.set(item.category.id, item.category.label)
        }
    }

    return [...byId]
        .map(([id, label]) => ({ value: String(id), label }))
        .sort((a, b) => a.label.localeCompare(b.label, 'fr'))
}

function matches(item: HabitSubscription, { search, categoryId, stat }: Filters): boolean {
    const needle = normalise(search.trim())

    return (
        (needle === '' || normalise(item.name).includes(needle)) &&
        (categoryId === '' || String(item.category?.id) === categoryId) &&
        (stat === '' || item.stat === stat)
    )
}

/** Accents and case aside: « eau » finds « Boire de l'eau ». */
function normalise(text: string): string {
    return text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase()
}
