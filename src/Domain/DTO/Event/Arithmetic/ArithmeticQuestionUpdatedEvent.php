<?php

declare(strict_types=1);

namespace App\Domain\DTO\Event\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\Event\EventInterface;

/** A calculation of a session was written to: answered. */
final readonly class ArithmeticQuestionUpdatedEvent implements EventInterface
{
    public function __construct(
        public ArithmeticQuestionDataModel $question,
        /** Whether this write answers it right: it earns, once. */
        public bool $answersRight,
    ) {
    }
}
