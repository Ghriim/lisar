import type { HabitSubscription } from '../../api/types'
import { DataList, LinkChip } from '../../components'
import { groupByCategoryIfAny } from '../categories/groupByCategory'
import { HabitCatalogItem } from './HabitCatalogItem'
import { useHabitSubscriptions } from './queries'

/**
 * « Gérer les habitudes »: every habit the person keeps, planned today or not, under its category —
 * each with its week and today's tick, as on the dashboard, its planning and the minus to drop it.
 * Taking a new one on is done on the catalogue page, which the link on top opens.
 */
export function KeptHabits() {
    const catalog = useHabitSubscriptions()
    const kept = (catalog.data ?? []).filter((item) => item.isSubscribed)

    return (
        // The link stays on top, the list alone scrolls: the window is `tall`.
        <div className="modal-fill">
            <div>
                <LinkChip to="/habitudes">Voir toutes les habitudes</LinkChip>
            </div>

            <div className="modal-scroll">
                {/* Under their category, like the panel the habits land in; the chip would repeat the heading. */}
                <DataList<HabitSubscription>
                    groups={groupByCategoryIfAny(kept, (item) => item.category)}
                    keyOf={(item) => item.habitId}
                    loading={catalog.isPending}
                    error={catalog.isError ? 'Le System ne répond pas. Réessaie dans un instant.' : null}
                    emptyText="Aucune habitude suivie pour le moment."
                    renderItem={(item) => <HabitCatalogItem item={item} />}
                />
            </div>
        </div>
    )
}
