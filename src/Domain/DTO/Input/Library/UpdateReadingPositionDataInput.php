<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** The page a reading « En cours » is at, from 0 to the book's pages. */
final readonly class UpdateReadingPositionDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotNull(message: 'current_position_required')]
        #[Assert\PositiveOrZero(message: 'current_position_invalid')]
        public ?int $currentPosition = null,
    ) {
    }
}
