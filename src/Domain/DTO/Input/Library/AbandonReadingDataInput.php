<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** Giving a reading up, or correcting where it stopped: the page, from 1 to the book's pages less one. */
final readonly class AbandonReadingDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotNull(message: 'stopped_at_position_required')]
        #[Assert\Positive(message: 'stopped_at_position_invalid')]
        public ?int $stoppedAtPosition = null,
    ) {
    }
}
