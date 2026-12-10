import type { Status } from '../../api/types'
import { statLabel } from './statFormat'

/** One level gained: a stat's, or the global one when `stat` is null. */
export interface LevelUp {
    stat: string | null
    from: number
    to: number
}

/**
 * The levels the second status stands above the first: the global one first, then each stat, in
 * the window's order. A level lost — an action taken back — is not one.
 */
export function levelUpsBetween(before: Status, after: Status): LevelUp[] {
    const ups: LevelUp[] = []

    if (after.progress.level > before.progress.level) {
        ups.push({ stat: null, from: before.progress.level, to: after.progress.level })
    }

    const levelsBefore = new Map(
        before.groups.flatMap((group) => group.stats).map((stat) => [stat.stat, stat.progress.level]),
    )

    after.groups
        .flatMap((group) => group.stats)
        .forEach((stat) => {
            const from = levelsBefore.get(stat.stat)

            if (from !== undefined && stat.progress.level > from) {
                ups.push({ stat: stat.stat, from, to: stat.progress.level })
            }
        })

    return ups
}

/** As the System says it: « Force 5 → 6 », or « Niveau 12 » for the global level. */
export function levelUpText(levelUp: LevelUp): string {
    return levelUp.stat === null ? `Niveau ${levelUp.to}` : `${statLabel(levelUp.stat)} ${levelUp.from} → ${levelUp.to}`
}
