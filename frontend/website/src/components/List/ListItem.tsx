import { ChevronDown, ChevronRight } from 'lucide-react'
import { useState, type CSSProperties, type ReactNode } from 'react'
import { IconButton } from '../Button/IconButton'
import { TextButton } from '../Button/TextButton'

interface ListItemProps {
    /** Plain text: it is also what the fold control announces. */
    title: string
    /** Makes the title open what it names — a book's page —, beside the row's own « Consulter ». */
    onOpen?: () => void
    /** Where a link lands: the row's anchor in its page. */
    id?: string
    /** A glyph in its own column at the head of the row, centred against it — what the row is about. */
    icon?: ReactNode
    /** Right after the title, dimmed. A progress count, a quantity, a duration. */
    note?: ReactNode
    description?: string | null
    /** The line under the title: chips, mostly. */
    meta?: ReactNode
    /** The cluster on the right. Icon buttons, usually. */
    actions?: ReactNode
    /**
     * A line of its own under the whole row, across its full width — under the actions too: what
     * needs the room, a habit's run of days.
     */
    footer?: ReactNode
    /** Colours the left edge: a priority, a status, a muscle group. */
    accent?: string
    /** Faded and struck through: something already dealt with, and out of the way. */
    muted?: boolean
    /**
     * A green left edge: something done that still stands to be read — a set ticked while the
     * workout runs keeps its measures in full view.
     */
    done?: boolean
    /** Shown under the row, in red: what the last action on it answered. */
    error?: string | null
    /** Nested items. Their presence is what makes the row foldable. */
    children?: ReactNode
    /** Folded is the default: a row should read as one line until someone asks for more. */
    defaultUnfolded?: boolean
}

/**
 * One row of a list, whatever the list is about. It owns its own fold state, because whether a
 * row is open is nobody else's business.
 */
export function ListItem({
    title,
    onOpen,
    id,
    icon,
    note,
    description,
    meta,
    actions,
    footer,
    accent,
    muted = false,
    done = false,
    error = null,
    children,
    defaultUnfolded = false,
}: ListItemProps) {
    const [unfolded, setUnfolded] = useState(defaultUnfolded)
    const foldable = children !== undefined && children !== null && children !== false
    const classes = ['list-item']
    if (muted) {
        classes.push('list-item-muted')
    }
    if (done) {
        classes.push('list-item-done')
    }

    return (
        <>
            <article
                id={id}
                className={classes.join(' ')}
                style={{ '--list-item-accent': accent } as CSSProperties}
            >
                {icon !== undefined && <span className="list-item-lead">{icon}</span>}

                <div className="list-item-body">
                    <div className="list-item-title">
                        {foldable && (
                            <IconButton
                                icon={unfolded ? ChevronDown : ChevronRight}
                                small
                                expanded={unfolded}
                                label={unfolded ? 'Replier' : 'Déplier'}
                                subject={title}
                                onClick={() => setUnfolded((open) => !open)}
                            />
                        )}

                        {onOpen === undefined ? (
                            <span>{title}</span>
                        ) : (
                            <TextButton ariaLabel={`Consulter « ${title} »`} onClick={onOpen}>
                                {title}
                            </TextButton>
                        )}

                        {note !== undefined && <span className="list-item-note">{note}</span>}
                    </div>

                    {description !== null && description !== undefined && description !== '' && (
                        <p className="list-item-description">{description}</p>
                    )}

                    {meta !== undefined && <div className="list-item-meta">{meta}</div>}

                    {error !== null && <p className="field-error">{error}</p>}
                </div>

                {actions !== undefined && <div className="list-item-actions">{actions}</div>}

                {footer !== undefined && <div className="list-item-footer">{footer}</div>}
            </article>

            {foldable && unfolded && <div className="list-item-children">{children}</div>}
        </>
    )
}
