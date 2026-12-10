import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import * as api from '../../api/endpoints'
import { onExperience } from '../../api/client'
import type { Status } from '../../api/types'

/** The status' key: re-read as soon as the API says the experience has moved. */
export const STATUS = ['status'] as const

export function useStatus() {
    return useQuery({
        queryKey: STATUS,
        queryFn: api.fetchStatus,
    })
}

/**
 * Keeps the status in step with the experience: every write of the person answers with where
 * their experience stands, so whatever earned some — a task done, a habit ticked, a tracker
 * keeping a habit — or took some back, the status is re-read, stats and levels with it, without
 * each feature having to know what earns. Mounted once, over the signed-in pages.
 */
export function useExperienceSync(): void {
    const queryClient = useQueryClient()

    useEffect(
        () =>
            onExperience((progress) => {
                const shown = queryClient.getQueryData<Status>(STATUS)?.progress

                if (shown?.experience === progress.experience && shown.level === progress.level) {
                    return
                }

                void queryClient.invalidateQueries({ queryKey: STATUS })
            }),
        [queryClient],
    )
}
