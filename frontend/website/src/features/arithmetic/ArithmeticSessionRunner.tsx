import { ArrowLeft, Repeat } from 'lucide-react'
import { useEffect, useState } from 'react'
import { ApiError } from '../../api/client'
import type { ArithmeticSession } from '../../api/types'
import { Alert, Button, Chip, DecimalField, Form, ProgressBar, Row, Stack, useViolations } from '../../components'
import { formatNumber, parseAnswer } from './arithmeticLevels'
import { useAnswerArithmeticQuestion } from './queries'

/** How often the countdown is redrawn. */
const TICK_MILLISECONDS = 200

interface ArithmeticSessionRunnerProps {
    /** As the server started it, with its first calculation. */
    started: ArithmeticSession
    /** When its time is up, on this device's clock: its 60 seconds, counted from when it arrived. */
    deadline: number
    /** The record at its level before it; null when never played. */
    previousRecord: number | null
    /** Whether the level after it was still locked: a session good enough opens it. */
    nextWasLocked: boolean
    unlockThreshold: number
    /** Once its time is up: the screen around it reads its records and levels again. */
    onOver: () => void
    onRestart: (level: number) => void
    onLeave: () => void
}

/**
 * A session, full screen: the calculation large, the field to answer in — it keeps the keyboard,
 * Entrée sends —, the time left, and how the last answer was corrected. The server corrects and
 * counts; the countdown is this device's, and the server has the last word: an answer it receives
 * past the 60 seconds is refused, and the session ends there. Then its result.
 */
export function ArithmeticSessionRunner({ started, deadline, previousRecord, nextWasLocked, unlockThreshold, onOver, onRestart, onLeave }: ArithmeticSessionRunnerProps) {
    const [session, setSession] = useState(started)
    const [typed, setTyped] = useState('')
    const [unreadable, setUnreadable] = useState(false)
    const [isOver, setOver] = useState(false)
    const remaining = useRemaining(deadline)
    const answer = useAnswerArithmeticQuestion()
    const violations = useViolations(answer.error)
    const total = Date.parse(started.endsAt) - Date.parse(started.startedAt)

    const timeIsUp = isOver || remaining <= 0
    useEffect(() => {
        if (timeIsUp) {
            onOver()
        }
        // Once, when the time is up.
    }, [timeIsUp])

    if (timeIsUp) {
        const isRecord = session.rightAnswerCount > 0 && (previousRecord === null || session.rightAnswerCount > previousRecord)
        const unlocks = nextWasLocked && session.level < 5 && session.rightAnswerCount >= unlockThreshold

        return (
            <Stack>
                <p className="arithmetic-result">
                    {`${session.rightAnswerCount} bonne${session.rightAnswerCount > 1 ? 's' : ''} réponse${session.rightAnswerCount > 1 ? 's' : ''} sur ${session.answerCount}`}
                </p>
                <Row>
                    <Chip tone="xp">{`+${session.experience} XP`}</Chip>
                    {isRecord && <Chip tone="filled">Nouveau record</Chip>}
                    {unlocks && <Chip tone="filled">{`Niveau ${session.level + 1} débloqué`}</Chip>}
                </Row>
                <Row>
                    <Button icon={Repeat} onClick={() => onRestart(session.level)}>
                        Recommencer
                    </Button>
                    <Button icon={ArrowLeft} variant="secondary" onClick={onLeave}>
                        Revenir
                    </Button>
                </Row>
            </Stack>
        )
    }

    const question = session.question
    const correction = session.correction

    const submit = async () => {
        const value = parseAnswer(typed)
        setUnreadable(value === null)
        if (value === null || question === null || answer.isPending) {
            return
        }

        try {
            setSession(await answer.mutateAsync({ id: question.id, answer: value }))
            setTyped('')
        } catch (error) {
            if (error instanceof ApiError && error.violationsFor('id').includes('session_over')) {
                setOver(true)
            }
        }
    }

    return (
        <Stack>
            <Row>
                <span className="arithmetic-clock">{formatRemaining(remaining)}</span>
                <span className="tracker-note">{`${session.rightAnswerCount} / ${session.answerCount}`}</span>
            </Row>
            <ProgressBar value={remaining} max={total} label={`${Math.ceil(remaining / 1000)} secondes restantes`} />

            <p className="arithmetic-expression" aria-live="polite">
                {question?.expression}
            </p>

            <Form onSubmit={submit}>
                <DecimalField
                    label="Ta réponse"
                    hideLabel
                    autoFocus
                    value={typed}
                    onChange={(value) => {
                        setTyped(value)
                        setUnreadable(false)
                    }}
                    errors={unreadable ? ['answer_invalid'] : violations.for('answer')}
                />
                <Button submit disabled={answer.isPending}>
                    Valider
                </Button>
            </Form>
            {violations.isGeneral && <Alert>Le System n’a pas pu corriger. Réessaie.</Alert>}

            {correction !== null && correction.answer !== null && (
                <p className={correction.isRight === true ? 'arithmetic-correction arithmetic-correction-right' : 'arithmetic-correction arithmetic-correction-wrong'}>
                    {correction.isRight === true
                        ? `Juste : ${correction.expression} = ${formatNumber(correction.answer)}`
                        : `Faux : ${correction.expression} = ${formatNumber(correction.answer)}, pas ${formatNumber(correction.givenAnswer ?? 0)}`}
                </p>
            )}
        </Stack>
    )
}

/** The time left before the deadline, in milliseconds, redrawn every tick; 0 once it is past. */
function useRemaining(deadline: number): number {
    const [now, setNow] = useState(() => Date.now())

    useEffect(() => {
        const timer = setInterval(() => setNow(Date.now()), TICK_MILLISECONDS)

        return () => clearInterval(timer)
    }, [])

    return Math.max(0, deadline - now)
}

/** « 0:42 ». */
function formatRemaining(milliseconds: number): string {
    const seconds = Math.ceil(milliseconds / 1000)

    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`
}
