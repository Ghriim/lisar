import { ArrowLeft, ArrowRight } from 'lucide-react'
import { useState } from 'react'
import type { ArithmeticSession } from '../../api/types'
import { Chip, DataList, IconButton, ListItem, Row } from '../../components'
import { useArithmeticHistory } from './queries'

/** The past sessions, the latest first, a page at a time: when, the level, the right answers, what each earned. */
export function ArithmeticHistory() {
    const [page, setPage] = useState(1)
    const history = useArithmeticHistory(page)
    const pageCount = history.data === undefined ? 1 : Math.max(1, Math.ceil(history.data.total / history.data.perPage))

    return (
        <>
            <DataList<ArithmeticSession>
                groups={[{ items: history.data?.items ?? [] }]}
                keyOf={(session) => session.id}
                loading={history.isPending}
                error={history.isError ? 'Le System ne répond pas. Réessaie dans un instant.' : null}
                emptyText="Aucune session pour l’instant."
                renderItem={(session) => (
                    <ListItem
                        title={`Niveau ${session.level}`}
                        note={formatStartedAt(session.startedAt)}
                        meta={
                            <>
                                <Chip>{`${session.rightAnswerCount} / ${session.answerCount} bonnes réponses`}</Chip>
                                <Chip tone="xp">{`+${session.experience} XP`}</Chip>
                            </>
                        }
                    />
                )}
            />

            {pageCount > 1 && (
                <Row style={{ justifyContent: 'center', marginTop: 'var(--step)' }}>
                    <IconButton icon={ArrowLeft} label="Page précédente" disabled={page === 1} onClick={() => setPage(page - 1)} />
                    <span className="tracker-note">
                        Page {page} / {pageCount}
                    </span>
                    <IconButton icon={ArrowRight} label="Page suivante" disabled={page >= pageCount} onClick={() => setPage(page + 1)} />
                </Row>
            )}
        </>
    )
}

/** « sam. 19 déc., 19:00 ». */
function formatStartedAt(startedAt: string): string {
    return new Date(startedAt).toLocaleString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
}
