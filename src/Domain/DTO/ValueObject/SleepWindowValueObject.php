<?php

declare(strict_types=1);

namespace App\Domain\DTO\ValueObject;

use DateTimeImmutable;

/**
 * The two moments a night is, in the timezone days are counted in. Worked out by
 * SleepWindowValueObjectFactory, from the two times a person gives and the day they woke up on.
 */
final readonly class SleepWindowValueObject
{
    public function __construct(
        public DateTimeImmutable $bedtimeAt,
        public DateTimeImmutable $wakeUpAt,
    ) {
    }
}
