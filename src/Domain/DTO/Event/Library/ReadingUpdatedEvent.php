<?php

declare(strict_types=1);

namespace App\Domain\DTO\Event\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\Event\EventInterface;

/** A reading was written to — started, ended, reopened, its page moved, or its stopping page corrected. */
final readonly class ReadingUpdatedEvent implements EventInterface
{
    public function __construct(
        public ReadingDataModel $reading,
        /**
         * Whether this write ends it, or changes how it ended — read rather than abandoned, or
         * another stopping page: it earns by what it now holds.
         */
        public bool $ends,
        /** Whether what it earned goes back: reopened, or ended otherwise than it was. */
        public bool $takesBack,
    ) {
    }
}
