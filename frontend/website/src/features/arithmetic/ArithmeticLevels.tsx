import { Lock, Play } from 'lucide-react'
import type { ArithmeticOverview } from '../../api/types'
import { Chip, IconButton, ListItem, Stack } from '../../components'
import { levelDescription } from './arithmeticLevels'

interface ArithmeticLevelsProps {
    overview: ArithmeticOverview
    onStart: (level: number) => void
    /** A session being started: no second one meanwhile. */
    starting: boolean
}

/**
 * The five levels, one line each: what it asks, what a right answer earns, the record there, and
 * « Commencer ». A level not open yet shows a lock and what opens it, and cannot be started.
 */
export function ArithmeticLevels({ overview, onStart, starting }: ArithmeticLevelsProps) {
    return (
        <Stack>
            {overview.levels.map(({ level, isUnlocked, record, experiencePerRightAnswer }) => (
                <ListItem
                    key={level}
                    title={`Niveau ${level}`}
                    description={levelDescription(level)}
                    muted={!isUnlocked}
                    meta={
                        <>
                            <Chip tone="xp">{`${experiencePerRightAnswer} XP par bonne réponse`}</Chip>
                            {record !== null && <Chip>{`Record : ${record}`}</Chip>}
                            {!isUnlocked && (
                                <Chip>
                                    <Lock size={12} strokeWidth={2} role="img" aria-label="Verrouillé" />
                                    {` ${overview.unlockThreshold} bonnes réponses au niveau ${level - 1}`}
                                </Chip>
                            )}
                        </>
                    }
                    actions={
                        <IconButton
                            icon={Play}
                            label="Commencer"
                            subject={`le niveau ${level}`}
                            variant="primary"
                            disabled={!isUnlocked || starting}
                            onClick={() => onStart(level)}
                        />
                    }
                />
            ))}
        </Stack>
    )
}
