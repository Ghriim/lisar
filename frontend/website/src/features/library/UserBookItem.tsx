import { Eye } from 'lucide-react'
import type { UserBook } from '../../api/types'
import { IconButton, ListItem } from '../../components'
import { BookCover } from './BookCover'
import { authorsOf, currentEdition } from './readingFormat'

interface UserBookItemProps {
    userBook: UserBook
    /** Goes to the book's page, where everything about it is done. */
    onView: (userBook: UserBook) => void
}

/**
 * A book of the library as a line: the cover of the edition its reading is read in, the title, the
 * authors under it — nothing else. The title and « Consulter » both lead to the book's page, where
 * every action is.
 */
export function UserBookItem({ userBook, onView }: UserBookItemProps) {
    const title = userBook.book.title

    return (
        <ListItem
            title={title}
            icon={<BookCover edition={currentEdition(userBook)} />}
            description={authorsOf(userBook.book)}
            onOpen={() => onView(userBook)}
            actions={<IconButton icon={Eye} label="Consulter" subject={title} onClick={() => onView(userBook)} />}
        />
    )
}
