import { CalendarDays, Minus, Plus } from 'lucide-react'
import { useState } from 'react'
import type { HabitSubscription } from '../../api/types'
import { Chip, IconButton, ListItem } from '../../components'
import { formatSchedulesShort } from '../planning/planningFormat'
import { statLabel } from '../status/statFormat'
import { HabitSchedule } from './HabitSchedule'
import { HabitTick } from './HabitTick'
import { HabitWeek } from './HabitWeek'
import { habitStreak } from './habitStreak'
import { useSubscribeHabit, useUnsubscribeHabit } from './queries'

interface HabitCatalogItemProps {
    item: HabitSubscription
    /** Its category as a chip — left out where the list already sits under category headings. */
    showCategory?: boolean
}

/**
 * One catalogue habit, in the kept habits' window and on the catalogue page: how it is kept and
 * the stat it feeds and, once taken on, the days it counts, its run, today's tick and its last
 * seven days — the dashboard's line. The plus takes it on and unfolds its planning under it, on the
 * form of the « tous les jours » it starts with; a kept habit's « Planifier » unfolds it again; the
 * minus drops it, its history kept.
 */
export function HabitCatalogItem({ item, showCategory = false }: HabitCatalogItemProps) {
    const subscribe = useSubscribeHabit()
    const unsubscribe = useUnsubscribeHabit()
    // Unfolded on the plus, so that the days it counts are said at once; null when folded.
    const [opened, setOpened] = useState<{ justSubscribed: boolean } | null>(null)
    const pending = subscribe.isPending || unsubscribe.isPending
    const isOpen = item.isSubscribed && opened !== null

    const details = item.isSubscribed
        ? [formatSchedulesShort(item.schedules), item.kept === null ? null : `série ${habitStreak(item.kept)} j`]
              .filter((part) => part !== null)
              .join(' · ')
        : undefined

    return (
        <div className={isOpen ? 'habit-catalog-item habit-catalog-item-open' : 'habit-catalog-item'}>
            <ListItem
                title={item.name}
                note={details === '' ? undefined : details}
                meta={
                    <>
                        {showCategory && item.category !== null && <Chip tone="filled">{item.category.label}</Chip>}
                        <Chip>{statLabel(item.stat)}</Chip>
                        <Chip>{item.sourceKind === 'tracker' ? 'Automatique' : 'Manuel'}</Chip>
                    </>
                }
                actions={
                    item.isSubscribed ? (
                        <>
                            {item.kept !== null && <HabitTick habit={item.kept} />}
                            <IconButton
                                icon={CalendarDays}
                                label="Planifier"
                                subject={item.name}
                                expanded={isOpen}
                                onClick={() => setOpened(isOpen ? null : { justSubscribed: false })}
                            />
                            <IconButton
                                icon={Minus}
                                variant="danger"
                                label="Retirer"
                                subject={item.name}
                                disabled={pending}
                                onClick={() => unsubscribe.mutate(item.habitId, { onSuccess: () => setOpened(null) })}
                            />
                        </>
                    ) : (
                        <IconButton
                            icon={Plus}
                            variant="primary"
                            label="Suivre"
                            subject={item.name}
                            disabled={pending}
                            onClick={() => subscribe.mutate(item.habitId, { onSuccess: () => setOpened({ justSubscribed: true }) })}
                        />
                    )
                }
                footer={item.kept === null ? undefined : <HabitWeek days={item.kept.days} />}
            />

            {isOpen && (
                <div className="habit-catalog-schedule">
                    <HabitSchedule
                        key={opened.justSubscribed ? 'new' : 'kept'}
                        habitId={item.habitId}
                        habitName={item.name}
                        editFirst={opened.justSubscribed}
                    />
                </div>
            )}
        </div>
    )
}
