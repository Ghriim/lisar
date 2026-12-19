import { Plus } from 'lucide-react'
import { useState } from 'react'
import type { Reading, ReadingStatus, UserBook } from '../api/types'
import { DataList, IconButton, Modal, Stack, SystemPanel, Tabs } from '../components'
import { AddBookForm } from '../features/library/AddBookForm'
import { PositionForm } from '../features/library/PositionForm'
import { ReadAgainForm } from '../features/library/ReadAgainForm'
import { UserBookDetails } from '../features/library/UserBookDetails'
import { UserBookForm } from '../features/library/UserBookForm'
import { UserBookItem } from '../features/library/UserBookItem'
import { useLibrary } from '../features/library/queries'
import { editionOf, shownReading } from '../features/library/readingFormat'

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

/** What is open over the page, if anything. The library book is named by its id: the window shows it as it now stands. */
type Window =
    | { kind: 'add' }
    | { kind: 'position'; userBookId: number; reading: Reading }
    | { kind: 'abandon'; userBookId: number; reading: Reading }
    | { kind: 'details'; userBookId: number }
    | { kind: 'edit'; userBookId: number }
    | { kind: 'again'; userBookId: number }

/**
 * The library: the books read, being read, given up on or meant to be read, in four tabs drawn
 * from one call — switching tabs asks the server nothing. A book shows once, in the tab of the
 * reading it is shown by; a book of the catalogue is added from the heading.
 */
export function LibraryPage() {
    const library = useLibrary()
    const [tab, setTab] = useState<ReadingStatus>('reading')
    const [open, setOpen] = useState<Window | null>(null)
    const all = library.data ?? []
    const close = () => setOpen(null)
    const inTab = (status: ReadingStatus) => all.filter((userBook) => shownReading(userBook).status === status)
    const opened = open !== null && 'userBookId' in open ? all.find((userBook) => userBook.id === open.userBookId) : undefined

    return (
        <SystemPanel
            title="Bibliothèque"
            actions={<IconButton icon={Plus} label="Ajouter un livre" large variant="primary" onClick={() => setOpen({ kind: 'add' })} />}
        >
            <Stack>
                <Tabs<ReadingStatus>
                    tabs={TABS.map((status) => ({
                        value: status,
                        label: library.isSuccess ? `${TAB_LABELS[status]} · ${inTab(status).length}` : TAB_LABELS[status],
                    }))}
                    current={tab}
                    onChange={setTab}
                />

                <DataList<UserBook>
                    groups={[{ items: inTab(tab) }]}
                    keyOf={(userBook) => userBook.id}
                    loading={library.isPending}
                    error={library.isError ? 'Le System ne répond pas. Réessaie dans un instant.' : null}
                    emptyText={EMPTY[tab]}
                    renderItem={(userBook) => (
                        <UserBookItem
                            userBook={userBook}
                            onNotePosition={(one, reading) => setOpen({ kind: 'position', userBookId: one.id, reading })}
                            onAbandon={(one, reading) => setOpen({ kind: 'abandon', userBookId: one.id, reading })}
                            onView={(one) => setOpen({ kind: 'details', userBookId: one.id })}
                        />
                    )}
                />
            </Stack>

            {open?.kind === 'add' && (
                <Modal title="Ajouter un livre" onClose={close} tall>
                    <AddBookForm library={all} onDone={close} />
                </Modal>
            )}
            {opened !== undefined && open?.kind === 'position' && (
                <Modal title={`Où en es-tu · ${opened.book.title}`} onClose={close}>
                    <PositionForm reading={open.reading} edition={editionOf(open.reading, opened)} purpose="position" onDone={close} />
                </Modal>
            )}
            {opened !== undefined && open?.kind === 'abandon' && (
                <Modal title={`Abandonner · ${opened.book.title}`} onClose={close}>
                    <PositionForm reading={open.reading} edition={editionOf(open.reading, opened)} purpose="abandon" onDone={close} />
                </Modal>
            )}
            {opened !== undefined && open?.kind === 'details' && (
                <Modal title={opened.book.title} onClose={close}>
                    <UserBookDetails
                        userBook={opened}
                        onEdit={() => setOpen({ kind: 'edit', userBookId: opened.id })}
                        onReadAgain={() => setOpen({ kind: 'again', userBookId: opened.id })}
                        onDone={close}
                    />
                </Modal>
            )}
            {opened !== undefined && open?.kind === 'edit' && (
                <Modal title={`Modifier · ${opened.book.title}`} onClose={() => setOpen({ kind: 'details', userBookId: opened.id })}>
                    <UserBookForm userBook={opened} onDone={() => setOpen({ kind: 'details', userBookId: opened.id })} />
                </Modal>
            )}
            {opened !== undefined && open?.kind === 'again' && (
                <Modal title={`Relire · ${opened.book.title}`} onClose={() => setOpen({ kind: 'details', userBookId: opened.id })}>
                    <ReadAgainForm userBook={opened} onDone={() => setOpen({ kind: 'details', userBookId: opened.id })} />
                </Modal>
            )}
        </SystemPanel>
    )
}
