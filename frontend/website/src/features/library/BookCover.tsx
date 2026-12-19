import { BookOpen } from 'lucide-react'
import type { Book } from '../../api/types'

/** The book's cover, or a plain placeholder when the catalogue has none. */
export function BookCover({ book }: { book: Book }) {
    if (book.coverUrl === null) {
        return (
            <span className="book-cover book-cover-placeholder" aria-hidden="true">
                <BookOpen size={20} />
            </span>
        )
    }

    return <img className="book-cover" src={book.coverUrl} alt="" loading="lazy" />
}
