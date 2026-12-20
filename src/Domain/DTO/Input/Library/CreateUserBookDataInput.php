<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Adding a book of the catalogue to one's library: the book, the edition its first reading is in,
 * and where that reading goes. All three are chosen by the person: nothing is preselected, so absent
 * is refused.
 */
final readonly class CreateUserBookDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotNull(message: 'book_required')]
        #[Assert\Positive(message: 'book_invalid')]
        public ?int $bookId = null,

        #[Assert\NotNull(message: 'edition_required')]
        #[Assert\Positive(message: 'edition_invalid')]
        public ?int $editionId = null,

        // « Envie », « À lire » or « En cours »: a reading starts open.
        #[Assert\NotNull(message: 'status_required')]
        #[Assert\Choice(choices: ReadingStatusRegistry::OPEN, message: 'status_invalid')]
        public ?string $status = null,
    ) {
    }
}
