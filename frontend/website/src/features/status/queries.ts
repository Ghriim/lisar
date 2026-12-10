import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useCallback, useEffect, useRef, useState } from 'react'
import * as api from '../../api/endpoints'
import { onExperience } from '../../api/client'
import type { Status } from '../../api/types'
import type { SystemNotice } from '../../components'
import { levelUpsBetween, levelUpText } from './levelUps'

/** The status' key: re-read as soon as the API says the experience has moved. */
export const STATUS = ['status'] as const

export function useStatus() {
    return useQuery({
        queryKey: STATUS,
        queryFn: api.fetchStatus,
    })
}

/**
 * Keeps the status in step with the experience, and announces the levels gained: every write of
 * the person answers with where their experience stands, so whatever earned some — a task done,
 * a habit ticked, a tracker keeping a habit — or took some back, the status is re-read, stats and
 * levels with it, without each feature having to know what earns. The status is held on every
 * signed-in page, so there is always one to compare with. Mounted once, over the signed-in pages;
 * hands back the messages to show.
 */
export function useExperienceSync(): { notices: SystemNotice[]; close: (id: string) => void } {
    const queryClient = useQueryClient()
    const [notices, setNotices] = useState<SystemNotice[]>([])
    const nextId = useRef(0)

    useStatus()

    useEffect(
        () =>
            onExperience((progress) => {
                const before = queryClient.getQueryData<Status>(STATUS)

                if (before?.progress.experience === progress.experience && before.progress.level === progress.level) {
                    return
                }

                void queryClient.fetchQuery({ queryKey: STATUS, queryFn: api.fetchStatus, staleTime: 0 }).then((after) => {
                    if (before === undefined) {
                        return
                    }

                    const ups = levelUpsBetween(before, after).map((levelUp) => ({
                        id: String(nextId.current++),
                        title: 'Niveau supérieur',
                        text: levelUpText(levelUp),
                    }))

                    if (ups.length > 0) {
                        setNotices((shown) => [...shown, ...ups])
                    }
                })
            }),
        [queryClient],
    )

    const close = useCallback((id: string) => {
        setNotices((shown) => shown.filter((notice) => notice.id !== id))
    }, [])

    return { notices, close }
}
