<?php

declare(strict_types=1);

namespace App\Infrastructure\Clock;

use App\Domain\Gateway\Contract\DayClockContractGateway;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The system clock, read in the timezone set by `%tracking_timezone%`, behind the Domain's own
 * contract.
 *
 * The timezone is fixed for everyone for now: the profile stores none, and guessing from the
 * browser would make the server trust a value it cannot check. The day lisar has users in
 * another timezone, this is the one class to reopen.
 */
final readonly class DayClock implements DayClockContractGateway
{
    public function __construct(
        private ClockInterface $clock,
        #[Autowire('%tracking_timezone%')]
        private string $timezone,
    ) {
    }

    /** The instant, in the form it is stored: unambiguous. */
    public function now(): DateTimeImmutable
    {
        return $this->asStoredInstant($this->clock->now());
    }

    /**
     * The same instant in UTC — the only form a timezone-less `DATETIME` column may be given.
     *
     * Handing such a column a moment carried in `Europe/Paris` writes its wall clock and loses
     * the offset, so the same moment comes back two hours earlier. Anything building a moment
     * from a day or from a local time passes it through here first.
     */
    public function asStoredInstant(DateTimeInterface $moment): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($moment)->setTimezone(new DateTimeZone('UTC'));
    }

    /** Today, as a calendar day with no time of day, in the timezone days are counted in. */
    public function today(): DateTimeImmutable
    {
        return $this->inDisplayZone($this->clock->now())->setTime(0, 0);
    }

    /** Whether that calendar day is the one in progress. */
    public function isCurrentDay(DateTimeInterface $day): bool
    {
        return $day->format('Y-m-d') === $this->today()->format('Y-m-d');
    }

    /**
     * The same instant, read in the timezone the application counts days in — which is the wall
     * clock a person expects to see next to what they logged.
     */
    public function inDisplayZone(DateTimeInterface $moment): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($moment)->setTimezone(new DateTimeZone($this->timezone));
    }
}
