<?php

declare(strict_types=1);

namespace App\Domain\Factory\ValueObjectFactory;

use App\Domain\DTO\ValueObject\SleepWindowValueObject;
use DateTimeImmutable;

use function intdiv;

/**
 * Where "I went to bed at 23:30 and got up at 07:00" becomes two instants. The rule is the one
 * thing that makes the pair unambiguous: **a bedtime later in the day than the wake-up time is
 * the evening before**. 23:30 → 07:00 is a night; 01:00 → 09:00 is the same night begun after
 * midnight.
 */
final readonly class SleepWindowValueObjectFactory
{
    private const int MINUTES_PER_HOUR = 60;

    /**
     * @param DateTimeImmutable $wakingDay        the day one got up on, with no time of day
     * @param int               $bedtimeInMinutes minutes since midnight
     * @param int               $wakeUpInMinutes  minutes since midnight
     */
    public function buildOne(DateTimeImmutable $wakingDay, int $bedtimeInMinutes, int $wakeUpInMinutes): SleepWindowValueObject
    {
        $bedtimeDay = $bedtimeInMinutes > $wakeUpInMinutes ? $wakingDay->modify('-1 day') : $wakingDay;

        return new SleepWindowValueObject(
            $this->at($bedtimeDay, $bedtimeInMinutes),
            $this->at($wakingDay, $wakeUpInMinutes),
        );
    }

    private function at(DateTimeImmutable $day, int $minutesSinceMidnight): DateTimeImmutable
    {
        return $day->setTime(
            intdiv($minutesSinceMidnight, self::MINUTES_PER_HOUR),
            $minutesSinceMidnight % self::MINUTES_PER_HOUR,
        );
    }
}
