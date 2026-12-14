<?php

declare(strict_types=1);

namespace App\Domain\DataTransformer;

use DateTimeInterface;

use function intdiv;

/**
 * How long lies between two moments.
 *
 * Kept apart from DateDataTransformer, which formats one moment, and from TimeDataTransformer,
 * which speaks of a time of day: a duration is neither.
 */
final readonly class DurationDataTransformer
{
    private const int SECONDS_PER_MINUTE = 60;

    /**
     * The minutes between two instants, measured as the time that actually elapsed.
     *
     * Twice a year that is not what the clock on the wall says: on the night the clocks go
     * forward, 23:30 to 07:00 is six and a half hours, not seven and a half. The elapsed time is
     * the truth, and it is the one definition used everywhere — by the bounds that judge a night
     * and by the widget that shows it.
     */
    public static function instantsToMinutes(DateTimeInterface $from, DateTimeInterface $to): int
    {
        return intdiv($to->getTimestamp() - $from->getTimestamp(), self::SECONDS_PER_MINUTE);
    }
}
