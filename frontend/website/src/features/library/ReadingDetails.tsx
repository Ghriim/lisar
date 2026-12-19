import { RotateCcw, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { ApiError } from '../../api/client'
import type { Reading } from '../../api/types'
import { humanise } from '../../api/violations'
import { Alert, ConfirmDialog, DefinitionList, IconButton, Row, Stack } from '../../components'
import { useDeleteReading, useReopenReading } from './queries'
import { formatDate, formatExperience, STATUS_LABELS } from './readingFormat'

interface ReadingDetailsProps {
    reading: Reading
    onDone: () => void
}

/**
 * Everything about a reading, filled in or not — and the two things done from here: reopening
 * it, at any time, which takes back what it earned; deleting it, which does too, and asks first.
 */
export function ReadingDetails({ reading, onDone }: ReadingDetailsProps) {
    const reopen = useReopenReading()
    const remove = useDeleteReading()
    const [confirming, setConfirming] = useState(false)
    const isEnded = reading.status === 'read' || reading.status === 'abandoned'
    const failure = [reopen.error, remove.error].find((one) => one !== null)
    const title = reading.book.title

    return (
        <Stack>
            <DefinitionList
                items={[
                    { label: 'Auteur', value: reading.book.author, placeholder: 'Auteur inconnu', width: 'half' },
                    { label: 'Pages', value: reading.book.pageCount, placeholder: '—', width: 'quarter' },
                    { label: 'Statut', value: STATUS_LABELS[reading.status], placeholder: '—', width: 'quarter' },
                    { label: 'Page actuelle', value: reading.currentPage, placeholder: 'Pas encore notée', width: 'half' },
                    { label: 'Arrêté à la page', value: reading.stoppedAtPage, placeholder: 'Pas abandonné', width: 'half' },
                    { label: 'Commencé le', value: formatDate(reading.startedAt), placeholder: 'Pas encore commencé', width: 'half' },
                    { label: 'Fini le', value: formatDate(reading.endedAt), placeholder: 'Pas encore fini', width: 'half' },
                    {
                        label: isEnded ? 'Expérience gagnée' : 'Expérience à gagner',
                        value: formatExperience(reading.experience),
                        placeholder: '—',
                    },
                ]}
            />

            {failure instanceof ApiError && <Alert>{humanise(failure.code ?? 'action_failed')}</Alert>}

            <Row>
                {isEnded && (
                    <IconButton
                        icon={RotateCcw}
                        label="Rouvrir"
                        subject={title}
                        disabled={reopen.isPending}
                        onClick={() => reopen.mutate(reading.id, { onSuccess: onDone })}
                    />
                )}
                <IconButton icon={Trash2} label="Supprimer" subject={title} variant="danger" onClick={() => setConfirming(true)} />
            </Row>

            {confirming && (
                <ConfirmDialog
                    title="Supprimer cette lecture"
                    question={`« ${title} » quitte ta bibliothèque, et l’expérience qu’elle t’a rapportée t’est reprise.`}
                    confirmLabel="Supprimer"
                    onCancel={() => setConfirming(false)}
                    onConfirm={() => remove.mutate(reading.id, { onSuccess: onDone })}
                />
            )}
        </Stack>
    )
}
