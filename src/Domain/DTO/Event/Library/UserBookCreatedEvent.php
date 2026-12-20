<?php

declare(strict_types=1);

namespace App\Domain\DTO\Event\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\Event\EventInterface;

/** A book entered a person's library — rated already, maybe. */
final readonly class UserBookCreatedEvent implements EventInterface
{
    public function __construct(
        public UserBookDataModel $userBook,
    ) {
    }
}
