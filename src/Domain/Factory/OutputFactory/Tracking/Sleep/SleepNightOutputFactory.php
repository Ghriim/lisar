<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Tracking\Sleep;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\Tracking\SleepNightDataModel;
use App\Domain\DTO\Output\Tracking\Sleep\SleepNightDataOutput;
use App\Domain\Evaluator\DurationEvaluator;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use DateTimeImmutable;

final readonly class SleepNightOutputFactory
{
    public function __construct(
        private DayClockContractGateway $clock,
        private DurationEvaluator $durationEvaluator,
    ) {
    }

    public function buildOne(SleepNightDataModel $night): SleepNightDataOutput
    {
        $output = new SleepNightDataOutput();
        $output->day = (string) DateDataTransformer::dateToDayString($night->day);
        // Stored as the instants they are, shown on the clock the day is counted on: "23:30"
        // rather than the same moment written as 21:30 UTC, which nobody went to bed at.
        $output->bedtimeAt = DateDataTransformer::dateToString($this->clock->inDisplayZone($night->bedtimeAt));
        $output->wakeUpAt = DateDataTransformer::dateToString($this->clock->inDisplayZone($night->wakeUpAt));
        $output->durationInMinutes = $this->durationEvaluator->evaluate($night->bedtimeAt, $night->wakeUpAt);
        $output->moodRating = $night->moodRating;

        return $output;
    }

    /** A day whose night has not been noted. Reading must not write, so no row exists yet. */
    public function buildEmpty(DateTimeImmutable $day): SleepNightDataOutput
    {
        $output = new SleepNightDataOutput();
        $output->day = (string) DateDataTransformer::dateToDayString($day);

        return $output;
    }
}
