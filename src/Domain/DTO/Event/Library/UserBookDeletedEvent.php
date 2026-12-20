<?php

declare(strict_types=1);

namespace App\Domain\DTO\Event\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\Event\EventInterface;

/** A book left a person's library, with their rating. */
final readonly class UserBookDeletedEvent implements EventInterface
{
    public function __construct(
        /** Read before the delete: the book whose average it leaves. */
        public BookDataModel $book,
        /** Whether it took a rating with it: the book's average moves only then. */
        public bool $wasRated,
    ) {
    }
}
