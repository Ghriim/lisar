import { useEffect, useState } from 'react'
import { useLocation } from 'react-router-dom'
import type { MovementPersonalBests } from '../api/types'
import { Alert, Chip, DataList, EmptyState, Loader, SectionHeading, Stack, SystemPanel, TextField, TitledCard, type ListGroup } from '../components'
import { personalBestAnchor } from '../features/records/personalBestFormat'
import { PersonalBestRecordItem } from '../features/records/PersonalBestRecordItem'
import { usePersonalBests } from '../features/workouts/queries'

/**
 * The account's records: those of whole workouts first, then every movement on offer, by family,
 * one card per movement — every record there is to win, its value once beaten, « Pas encore
 * obtenu » until then. Each record unfolds on its progression.
 * A search on top narrows the movements by name; each card is folded until it is opened. Reached on
 * one record — from a set that beat it — the page opens its movement and brings it into view.
 */
export function RecordsPage() {
    const board = usePersonalBests()
    const target = useLocation().hash.slice(1)
    const [search, setSearch] = useState('')

    useEffect(() => {
        if (board.data !== undefined && target !== '') {
            document.getElementById(target)?.scrollIntoView({ block: 'center' })
        }
    }, [board.data, target])

    if (board.isPending) {
        return <Loader />
    }

    if (board.isError) {
        return <Alert>Le System ne répond pas. Réessaie dans un instant.</Alert>
    }

    return (
        <Stack>
            <SystemPanel title="Records de séance">
                {board.data.sessions.length === 0 ? (
                    <EmptyState>Aucun record pour l’instant : termine une séance.</EmptyState>
                ) : (
                    board.data.sessions.map((record) => (
                        <PersonalBestRecordItem key={`${record.kind}-${record.tier ?? ''}`} record={record} movementId={null} />
                    ))
                )}
            </SystemPanel>

            <section className="board-section" aria-labelledby="movement-records-title">
                <SectionHeading id="movement-records-title" title="Records par mouvement" />
                <TextField label="Chercher un mouvement" value={search} onChange={setSearch} placeholder="Développé, traction…" />
                <DataList<MovementPersonalBests>
                    groups={byFamily(board.data.movements.filter((movement) => matches(movement, search)))}
                    keyOf={(movement) => movement.movementId}
                    emptyText={search.trim() === '' ? 'Aucun mouvement proposé.' : 'Aucun mouvement ne correspond.'}
                    renderItem={(movement) => <MovementCard movement={movement} target={target} />}
                />
            </section>
        </Stack>
    )
}

/**
 * Folded to its name and how many of its records are won, until it is opened — or opened from the
 * start when the page was reached on one of its records.
 */
function MovementCard({ movement, target }: { movement: MovementPersonalBests; target: string }) {
    const won = movement.records.filter((record) => record.current !== null).length
    const holdsTarget = movement.records.some(
        (record) => personalBestAnchor({ ...record, movementId: movement.movementId }) === target,
    )

    return (
        <TitledCard
            title={movement.movementName}
            foldable
            defaultUnfolded={holdsTarget}
            meta={
                <>
                    {!movement.isOffered && <Chip>Retiré</Chip>}
                    <span className="list-item-note">{`${won} / ${movement.records.length}`}</span>
                </>
            }
        >
            {movement.records.length === 0 ? (
                <EmptyState>Aucun record</EmptyState>
            ) : (
                movement.records.map((record) => (
                    <PersonalBestRecordItem
                        key={`${record.kind}-${record.tier ?? ''}`}
                        record={record}
                        movementId={movement.movementId}
                    />
                ))
            )}
        </TitledCard>
    )
}

function matches(movement: MovementPersonalBests, search: string): boolean {
    const needle = normalise(search.trim())

    return needle === '' || normalise(movement.movementName).includes(needle)
}

/** Accents and case aside: « developpe » finds « Développé couché ». */
function normalise(text: string): string {
    return text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase()
}

/** The API answers them by family then by name: the groups follow that order. */
function byFamily(movements: MovementPersonalBests[]): ListGroup<MovementPersonalBests>[] {
    const groups: ListGroup<MovementPersonalBests>[] = []
    for (const movement of movements) {
        const last = groups[groups.length - 1]
        if (last !== undefined && last.label === movement.movementFamilyName) {
            last.items.push(movement)
        } else {
            groups.push({ label: movement.movementFamilyName, items: [movement] })
        }
    }

    return groups
}
