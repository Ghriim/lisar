<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Factory\ValueObjectFactory;

use App\Domain\Factory\ValueObjectFactory\SleepWindowValueObjectFactory;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * What makes a pair of times into a night: the rule that decides which day the bedtime falls on.
 */
final class SleepWindowValueObjectFactoryTest extends TestCase
{
    private const int BEDTIME_2330 = (23 * 60) + 30;
    private const int WAKE_UP_0700 = 7 * 60;

    private SleepWindowValueObjectFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = new SleepWindowValueObjectFactory();
    }

    /** The ordinary night: to bed before midnight, so the bedtime is the evening before. */
    public function testABedtimeAfterTheWakeUpTimeIsTheEveningBefore(): void
    {
        $window = $this->factory->buildOne($this->parisDay('2026-09-18'), self::BEDTIME_2330, self::WAKE_UP_0700);

        self::assertSame('2026-09-17 23:30', $window->bedtimeAt->format('Y-m-d H:i'));
        self::assertSame('2026-09-18 07:00', $window->wakeUpAt->format('Y-m-d H:i'));
    }

    /** The same night begun after midnight: both moments fall on the waking day. */
    public function testABedtimeBeforeTheWakeUpTimeIsTheSameDay(): void
    {
        $window = $this->factory->buildOne($this->parisDay('2026-09-18'), 60, 9 * 60);

        self::assertSame('2026-09-18 01:00', $window->bedtimeAt->format('Y-m-d H:i'));
        self::assertSame('2026-09-18 09:00', $window->wakeUpAt->format('Y-m-d H:i'));
    }

    /** Both moments keep the timezone of the day they were built from. */
    public function testItKeepsTheTimezoneOfTheWakingDay(): void
    {
        $window = $this->factory->buildOne($this->parisDay('2026-09-18'), self::BEDTIME_2330, self::WAKE_UP_0700);

        self::assertSame('Europe/Paris', $window->bedtimeAt->getTimezone()->getName());
        self::assertSame('Europe/Paris', $window->wakeUpAt->getTimezone()->getName());
    }

    private function parisDay(string $day): DateTimeImmutable
    {
        return new DateTimeImmutable($day, new DateTimeZone('Europe/Paris'));
    }
}
