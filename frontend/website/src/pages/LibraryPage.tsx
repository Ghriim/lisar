import { Plus } from 'lucide-react'
import { useState } from 'react'
import type { Reading, ReadingStatus } from '../api/types'
import { DataList, IconButton, Modal, Stack, SystemPanel, Tabs } from '../components'
import { AddBookForm } from '../features/library/AddBookForm'
import { PageForm } from '../features/library/PageForm'
import { ReadingDetails } from '../features/library/ReadingDetails'
import { ReadingItem } from '../features/library/ReadingItem'
import { useReadings } from '../features/library/queries'

/** The tabs, in their order: what is being read first, open on arrival. */
const TABS: ReadingStatus[] = ['reading', 'to_read', 'read', 'abandoned']

const TAB_LABELS: Record<ReadingStatus, string> = {
    reading: 'En cours',
    to_read: 'À lire',
    read: 'Lus',
    abandoned: 'Abandonnés',
}

const EMPTY: Record<ReadingStatus, string> = {
    reading: 'Aucune lecture en cours.',
    to_read: 'Rien à lire pour le moment.',
    read: 'Aucun livre lu pour l’instant.',
    abandoned: 'Aucun livre abandonné.',
}

/** What is open over the page, if anything. */
type Window =
    | { kind: 'add' }
    | { kind: 'page'; reading: Reading }
    | { kind: 'abandon'; reading: Reading }
    | { kind: 'details'; reading: Reading }

/**
 * The library: the books read, being read, given up on or meant to be read, in four tabs drawn
 * from one call — switching tabs asks the server nothing. Each line acts on its reading; a book of
 * the catalogue is added from the heading.
 */
export function LibraryPage() {
    const readings = useReadings()
    const [tab, setTab] = useState<ReadingStatus>('reading')
    const [open, setOpen] = useState<Window | null>(null)
    const all = readings.data ?? []
    const close = () => setOpen(null)

    const countOf = (status: ReadingStatus) => all.filter((reading) => reading.status === status).length

    return (
        <SystemPanel
            title="Bibliothèque"
            actions={<IconButton icon={Plus} label="Ajouter un livre" large variant="primary" onClick={() => setOpen({ kind: 'add' })} />}
        >
            <Stack>
                <Tabs<ReadingStatus>
                    tabs={TABS.map((status) => ({
                        value: status,
                        label: readings.isSuccess ? `${TAB_LABELS[status]} · ${countOf(status)}` : TAB_LABELS[status],
                    }))}
                    current={tab}
                    onChange={setTab}
                />

                <DataList<Reading>
                    groups={[{ items: all.filter((reading) => reading.status === tab) }]}
                    keyOf={(reading) => reading.id}
                    loading={readings.isPending}
                    error={readings.isError ? 'Le System ne répond pas. Réessaie dans un instant.' : null}
                    emptyText={EMPTY[tab]}
                    renderItem={(reading) => (
                        <ReadingItem
                            reading={reading}
                            onNotePage={(one) => setOpen({ kind: 'page', reading: one })}
                            onAbandon={(one) => setOpen({ kind: 'abandon', reading: one })}
                            onView={(one) => setOpen({ kind: 'details', reading: one })}
                        />
                    )}
                />
            </Stack>

            {open?.kind === 'add' && (
                <Modal title="Ajouter un livre" onClose={close} tall>
                    <AddBookForm readings={all} onDone={close} />
                </Modal>
            )}
            {open?.kind === 'page' && (
                <Modal title={`Noter la page · ${open.reading.book.title}`} onClose={close}>
                    <PageForm reading={open.reading} purpose="page" onDone={close} />
                </Modal>
            )}
            {open?.kind === 'abandon' && (
                <Modal title={`Abandonner · ${open.reading.book.title}`} onClose={close}>
                    <PageForm reading={open.reading} purpose="abandon" onDone={close} />
                </Modal>
            )}
            {open?.kind === 'details' && (
                <Modal title={open.reading.book.title} onClose={close}>
                    <ReadingDetails reading={all.find((one) => one.id === open.reading.id) ?? open.reading} onDone={close} />
                </Modal>
            )}
        </SystemPanel>
    )
}
