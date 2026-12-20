import { useNavigate, useParams } from 'react-router-dom'
import { Alert, Button, Loader, Row, Stack } from '../components'
import { UserBookDetails } from '../features/library/UserBookDetails'
import { useLibrary } from '../features/library/queries'

/**
 * One book of the library, and everything done with it. It is read off the library's one call —
 * the list it is opened from already holds it, so arriving asks the server nothing new.
 */
export function BookPage() {
    const id = Number(useParams().id)
    const library = useLibrary()
    const navigate = useNavigate()
    const back = () => void navigate('/bibliotheque')
    const userBook = library.data?.find((one) => one.id === id)

    return (
        <Stack>
            <Row>
                <Button variant="quiet" onClick={back}>
                    Revenir
                </Button>
            </Row>

            {library.isPending ? (
                <Loader />
            ) : library.isError ? (
                <Alert>Le System ne répond pas. Réessaie dans un instant.</Alert>
            ) : userBook === undefined ? (
                <Alert>Ce livre n’est pas dans ta bibliothèque.</Alert>
            ) : (
                <UserBookDetails userBook={userBook} onRemoved={back} />
            )}
        </Stack>
    )
}
