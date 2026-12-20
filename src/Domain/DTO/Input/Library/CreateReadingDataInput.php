<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use Symfony\Component\Validator\Constraints as Assert;

/** Reading a book of one's library again: where the new reading goes, chosen by the person. */
final readonly class CreateReadingDataInput implements DataInputInterface
{
    public function __construct(
        // « À lire » or « En cours »: the book is in hand already.
        #[Assert\NotNull(message: 'status_required')]
        #[Assert\Choice(choices: ReadingStatusRegistry::IN_HAND, message: 'status_invalid')]
        public ?string $status = null,
    ) {
    }
}
