<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Contract;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Where a day starts, and therefore what "today" means — for every perimeter, not just one. The
 * system clock and the timezone days are counted in are infrastructure concerns and live there;
 * this is the seam that keeps them out of the use cases.
 *
 * It draws a line the rest of the domain must not cross: **a moment is stored as the instant it
 * is**, in UTC, and the timezone is used only to decide which day that instant falls on and how
 * to show it. Storing the wall clock of Paris in a column that has no timezone is how a moment
 * comes back two hours wrong.
 */
interface DayClockContractGateway
{
    /** The instant, in the form it is stored: unambiguous. */
    public function now(): DateTimeImmutable;

    /**
     * The same instant in UTC — the only form a timezone-less `DATETIME` column may be given.
     * Anything building a moment from a day or from a local time passes it through here first.
     */
    public function asStoredInstant(DateTimeInterface $moment): DateTimeImmutable;

    /** Today, as a calendar day with no time of day, in the timezone days are counted in. */
    public function today(): DateTimeImmutable;

    /** Whether that calendar day is the one in progress. */
    public function isCurrentDay(DateTimeInterface $day): bool;

    /**
     * The same instant, read in the timezone the application counts days in — which is the wall
     * clock a person expects to see next to what they logged.
     */
    public function inDisplayZone(DateTimeInterface $moment): DateTimeImmutable;
}
