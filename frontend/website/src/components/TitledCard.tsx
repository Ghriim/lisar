import { useId, type ReactNode } from 'react'

interface TitledCardProps {
    /** What the card is about — a movement's name — with a line running from it to the right. */
    title: string
    /** Beside the title, on the right of the line: a chip, a count. */
    meta?: ReactNode
    children: ReactNode
    id?: string
}

/**
 * One card among several of a section, each about one thing: its name on top, in the monospace,
 * trailed by a line, the way a list group's heading is — what it holds under it.
 */
export function TitledCard({ title, meta, children, id }: TitledCardProps) {
    const headingId = useId()

    return (
        <section id={id} className="panel titled-card" aria-labelledby={headingId}>
            <header className="titled-card-heading">
                <h3 id={headingId} className="titled-card-title">
                    {title}
                </h3>
                {meta}
            </header>
            {children}
        </section>
    )
}
