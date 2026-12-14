<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Tracking\Weight;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\Tracking\WeightEntryDataModel;
use App\Domain\DTO\Output\Tracking\Weight\WeightDataOutput;
use App\Domain\Gateway\Contract\DayClockContractGateway;

final readonly class WeightOutputFactory
{
    public function __construct(private DayClockContractGateway $clock)
    {
    }

    public function buildOne(WeightEntryDataModel $entry): WeightDataOutput
    {
        $output = new WeightDataOutput();
        $output->weightInKilograms = $entry->weightInKilograms;
        $output->day = DateDataTransformer::dateToDayString($entry->day);
        // Stored as the instant it was, shown on the clock the day is counted on.
        $output->recordedAt = DateDataTransformer::dateToString($this->clock->inDisplayZone($entry->recordedAt));
        $output->isFromToday = $this->clock->isCurrentDay($entry->day);

        return $output;
    }

    /** An account that has never recorded a weight. Reading must not write, so nothing exists. */
    public function buildEmpty(): WeightDataOutput
    {
        return new WeightDataOutput();
    }
}
