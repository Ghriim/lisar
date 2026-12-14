<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\DataTransformer;

use App\Domain\DataTransformer\DurationDataTransformer;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * A duration is the time that elapsed between two instants — not what the wall clock says.
 */
final class DurationDataTransformerTest extends TestCase
{
    public function testItCountsTheMinutesBetweenTwoInstants(): void
    {
        self::assertSame(450, DurationDataTransformer::instantsToMinutes(
            $this->paris('2026-09-17 23:30'),
            $this->paris('2026-09-18 07:00'),
        ));
    }

    /** The night the clocks go forward: 23:30 to 07:00 is six and a half hours, not seven and a half. */
    public function testTheNightTheClocksGoForwardIsAnHourShorter(): void
    {
        self::assertSame(390, DurationDataTransformer::instantsToMinutes(
            $this->paris('2027-03-27 23:30'),
            $this->paris('2027-03-28 07:00'),
        ));
    }

    /** And the night they go back is an hour longer, for the same reason. */
    public function testTheNightTheClocksGoBackIsAnHourLonger(): void
    {
        self::assertSame(510, DurationDataTransformer::instantsToMinutes(
            $this->paris('2026-10-24 23:30'),
            $this->paris('2026-10-25 07:00'),
        ));
    }

    public function testItIgnoresTheTimezoneEachInstantIsCarriedIn(): void
    {
        self::assertSame(60, DurationDataTransformer::instantsToMinutes(
            $this->paris('2026-09-18 10:00'),
            new DateTimeImmutable('2026-09-18 09:00', new DateTimeZone('UTC')),
        ));
    }

    private function paris(string $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment, new DateTimeZone('Europe/Paris'));
    }
}
