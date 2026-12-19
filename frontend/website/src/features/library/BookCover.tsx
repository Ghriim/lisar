import { BookOpen } from 'lucide-react'
import type { Edition } from '../../api/types'

/** The edition's cover, or a plain placeholder when the catalogue has none. */
export function BookCover({ edition }: { edition: Edition }) {
    if (edition.coverUrl === null) {
        return (
            <span className="book-cover book-cover-placeholder" aria-hidden="true">
                <BookOpen size={20} />
            </span>
        )
    }

    return <img className="book-cover" src={edition.coverUrl} alt="" loading="lazy" />
}
