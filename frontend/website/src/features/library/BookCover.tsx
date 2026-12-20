import { BookOpen } from 'lucide-react'
import type { Edition } from '../../api/types'

/** The edition's cover, or a plain placeholder when the catalogue has none: small in a list, large on the book's page. */
export function BookCover({ edition, large = false }: { edition: Edition; large?: boolean }) {
    const classes = large ? 'book-cover book-cover-large' : 'book-cover'
    if (edition.coverUrl === null) {
        return (
            <span className={`${classes} book-cover-placeholder`} aria-hidden="true">
                <BookOpen size={large ? 48 : 20} />
            </span>
        )
    }

    return <img className={classes} src={edition.coverUrl} alt="" loading="lazy" />
}
