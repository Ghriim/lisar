<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** The edition an open reading is read in: one of its book's. */
final readonly class UpdateReadingEditionDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotNull(message: 'edition_required')]
        #[Assert\Positive(message: 'edition_invalid')]
        public ?int $editionId = null,
    ) {
    }
}
