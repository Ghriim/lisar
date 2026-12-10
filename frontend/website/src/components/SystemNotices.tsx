import { X } from 'lucide-react'
import { useEffect } from 'react'
import { createPortal } from 'react-dom'
import { IconButton } from './Button/IconButton'
import { SystemPanel } from './SystemPanel'

/** How long a message stays before it closes by itself. */
const LIFETIME_MS = 6000

export interface SystemNotice {
    id: string
    /** The System's label for it, shouted: « Niveau supérieur ». */
    title: string
    text: string
}

interface SystemNoticesProps {
    notices: SystemNotice[]
    onClose: (id: string) => void
}

/**
 * What the System announces, unasked, over whatever screen is open: stacked in the corner, each
 * closing by itself after a few seconds, or by hand. Read out by a screen reader as it arrives.
 */
export function SystemNotices({ notices, onClose }: SystemNoticesProps) {
    return createPortal(
        <div className="system-notices" role="status" aria-live="polite">
            {notices.map((notice) => (
                <Notice key={notice.id} notice={notice} onClose={onClose} />
            ))}
        </div>,
        document.body,
    )
}

function Notice({ notice, onClose }: { notice: SystemNotice; onClose: (id: string) => void }) {
    useEffect(() => {
        const timer = window.setTimeout(() => onClose(notice.id), LIFETIME_MS)

        return () => window.clearTimeout(timer)
    }, [notice.id, onClose])

    return (
        <SystemPanel
            className="system-notice"
            title={notice.title}
            titleInside
            actions={<IconButton icon={X} label="Fermer" bare small onClick={() => onClose(notice.id)} />}
        >
            <p className="system-notice-text">{notice.text}</p>
        </SystemPanel>
    )
}
