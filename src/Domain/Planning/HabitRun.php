<?php

declare(strict_types=1);

namespace App\Domain\Planning;

use DateTimeImmutable;

/**
 * A habit's run: its planned days kept one after the other. A day no entry asks for neither breaks
 * the run nor extends it; the day asked about, not kept yet, does not break it either — it is not
 * over. Its length is counted in calendar days, from its first planned day to the day asked about,
 * whatever the habit's rhythm. Nothing of this is stored: it is read from the habit's days.
 */
final readonly class HabitRun
{
    private const string DAY = 'Y-m-d';

    /**
     * How many calendar days the run in progress on `$day` has lasted, that day included; 0 when
     * there is none.
     *
     * @param array<string, true>|null $plannedDays day "YYYY-MM-DD" => true, over the habit's whole planning; null when it counts every day
     * @param array<string, bool>      $keptDays    day "YYYY-MM-DD" => kept, over the same span
     */
    public function lengthOn(?array $plannedDays, array $keptDays, DateTimeImmutable $day): int
    {
        $start = $this->startOn($plannedDays, $keptDays, $day);

        return null === $start ? 0 : (int) $start->diff($day->setTime(0, 0))->days + 1;
    }

    /**
     * The first day of the run in progress on `$day`, or null when there is none.
     *
     * @param array<string, true>|null $plannedDays
     * @param array<string, bool>      $keptDays
     */
    public function startOn(?array $plannedDays, array $keptDays, DateTimeImmutable $day): ?DateTimeImmutable
    {
        // A planning that asks for no day yet has no run.
        if ([] === $plannedDays) {
            return null;
        }

        $asked = $day->setTime(0, 0);
        $askedKey = $asked->format(self::DAY);
        // Nothing is planned before the first planned day: the walk back stops there.
        $floor = null === $plannedDays ? null : min(array_keys($plannedDays));

        $start = null;
        for ($current = $asked;; $current = $current->modify('-1 day')) {
            $key = $current->format(self::DAY);
            if (null !== $floor && $key < $floor) {
                break;
            }

            $isPlanned = null === $plannedDays || isset($plannedDays[$key]);
            $isKept = $keptDays[$key] ?? false;

            if (false === $isPlanned) {
                continue;
            }
            if (true === $isKept) {
                $start = $current;

                continue;
            }
            if ($key === $askedKey) {
                // Not kept yet, and not over: it leaves the run as it stands.
                continue;
            }

            break;
        }

        return $start;
    }
}
