<?php

declare(strict_types=1);

namespace App\Domain\DTO\Event\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\Event\EventInterface;

/** What a person says of a book of their library was written to: its edition, rating, review. */
final readonly class UserBookUpdatedEvent implements EventInterface
{
    public function __construct(
        public UserBookDataModel $userBook,
        /** Whether the rating moved — given, changed or taken back: the book's average moves with it. */
        public bool $ratingChanged,
    ) {
    }
}
