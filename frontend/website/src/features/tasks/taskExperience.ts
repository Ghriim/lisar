import type { Task } from '../../api/types'

/** What ticking a task off earns, as the API says: by its priority. Null on a subtask, which earns nothing. */
export function taskExperience(task: Task): number | null {
    return task.experience
}

/** « +30 XP », or « +— XP » when there is nothing to earn. */
export function formatExperience(experience: number | null): string {
    return `+${experience ?? '—'} XP`
}

