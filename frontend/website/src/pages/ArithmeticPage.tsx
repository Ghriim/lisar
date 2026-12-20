import { useState } from 'react'
import type { ArithmeticSession } from '../api/types'
import { Alert, Loader, ProgressBar, Stack, SystemPanel, useViolations } from '../components'
import { humanise } from '../api/violations'
import { ArithmeticHistory } from '../features/arithmetic/ArithmeticHistory'
import { ArithmeticLevels } from '../features/arithmetic/ArithmeticLevels'
import { ArithmeticSessionRunner } from '../features/arithmetic/ArithmeticSessionRunner'
import { useArithmeticOverview, useCreateArithmeticSession, useRefreshArithmetic } from '../features/arithmetic/queries'

/** A session under way, and what the screen knew before it — to tell a record or a level opened. */
interface Running {
    session: ArithmeticSession
    deadline: number
    previousRecord: number | null
    nextWasLocked: boolean
}

/**
 * Mental arithmetic: the five levels, what today earned against the ceiling, the history. A
 * session takes the whole screen while it runs, then gives way to its result.
 */
export function ArithmeticPage() {
    const overview = useArithmeticOverview()
    const create = useCreateArithmeticSession()
    const refresh = useRefreshArithmetic()
    const violations = useViolations(create.error)
    const [running, setRunning] = useState<Running | null>(null)

    if (overview.isPending) {
        return <Loader />
    }

    if (overview.isError) {
        return <Alert>Le System ne répond pas. Réessaie dans un instant.</Alert>
    }

    const { levels, experienceToday, experienceCeiling, unlockThreshold } = overview.data

    const start = (level: number) => {
        create.mutate(level, {
            onSuccess: (session) =>
                setRunning({
                    session,
                    // Its 60 seconds counted on this device's clock, from now: two clocks never agree.
                    deadline: Date.now() + (Date.parse(session.endsAt) - Date.parse(session.startedAt)),
                    previousRecord: levels.find((one) => one.level === level)?.record ?? null,
                    nextWasLocked: !(levels.find((one) => one.level === level + 1)?.isUnlocked ?? true),
                }),
        })
    }

    if (running !== null) {
        return (
            <SystemPanel title={`Calcul mental · Niveau ${running.session.level}`}>
                <ArithmeticSessionRunner
                    key={running.session.id}
                    started={running.session}
                    deadline={running.deadline}
                    previousRecord={running.previousRecord}
                    nextWasLocked={running.nextWasLocked}
                    unlockThreshold={unlockThreshold}
                    onOver={() => void refresh()}
                    onRestart={start}
                    onLeave={() => setRunning(null)}
                />
            </SystemPanel>
        )
    }

    const isCeilingReached = experienceToday >= experienceCeiling

    return (
        <Stack>
            <SystemPanel title="Calcul mental">
                <Stack>
                    <Stack>
                        <span className="tracker-note">{`${experienceToday} / ${experienceCeiling} XP aujourd’hui`}</span>
                        <ProgressBar value={experienceToday} max={experienceCeiling} label={`${experienceToday} sur ${experienceCeiling} XP aujourd’hui`} />
                        {isCeilingReached && (
                            <span className="tracker-note">Plafond atteint : les sessions comptent toujours pour les records et les niveaux, sans XP aujourd’hui.</span>
                        )}
                    </Stack>
                    {violations.for('level').map((code) => (
                        <Alert key={code}>{humanise(code)}</Alert>
                    ))}
                    {violations.isGeneral && <Alert>Le System n’a pas pu lancer la session. Réessaie.</Alert>}
                    <ArithmeticLevels overview={overview.data} onStart={start} starting={create.isPending} />
                </Stack>
            </SystemPanel>

            <SystemPanel title="Historique">
                <ArithmeticHistory />
            </SystemPanel>
        </Stack>
    )
}
