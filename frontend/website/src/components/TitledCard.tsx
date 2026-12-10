import { ChevronDown, ChevronRight } from 'lucide-react'
import { useId, useState, type ReactNode } from 'react'
import { IconButton } from './Button/IconButton'

interface TitledCardProps {
    /** What the card is about — a movement's name — with a line running from it to the right. */
    title: string
    /** Beside the title, on the right of the line: a chip, a count. */
    meta?: ReactNode
    children: ReactNode
    id?: string
    /** Set to fold the card down to its heading, a chevron before the title opening it. */
    foldable?: boolean
    /** For a foldable card: open to start with. Folded otherwise. */
    defaultUnfolded?: boolean
}

/**
 * One card among several of a section, each about one thing: its name on top, in the monospace,
 * trailed by a line, the way a list group's heading is — what it holds under it. A foldable one
 * shows its heading alone until it is opened.
 */
export function TitledCard({ title, meta, children, id, foldable = false, defaultUnfolded = false }: TitledCardProps) {
    const headingId = useId()
    const [unfolded, setUnfolded] = useState(defaultUnfolded)
    const open = !foldable || unfolded

    return (
        <section id={id} className={open ? 'panel titled-card' : 'panel titled-card titled-card-folded'} aria-labelledby={headingId}>
            <header className="titled-card-heading">
                {foldable && (
                    <IconButton
                        icon={unfolded ? ChevronDown : ChevronRight}
                        small
                        expanded={unfolded}
                        label={unfolded ? 'Replier' : 'Déplier'}
                        subject={title}
                        onClick={() => setUnfolded((was) => !was)}
                    />
                )}
                <h3 id={headingId} className="titled-card-title">
                    {title}
                </h3>
                {meta !== undefined && <div className="titled-card-meta">{meta}</div>}
            </header>
            {open && children}
        </section>
    )
}
