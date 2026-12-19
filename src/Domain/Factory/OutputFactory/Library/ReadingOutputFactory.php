<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Library;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\Output\Library\ReadingDataOutput;
use App\Domain\Evaluator\Gamification\ReadingXpEvaluator;

final readonly class ReadingOutputFactory
{
    public function __construct(private ReadingXpEvaluator $readingXpEvaluator)
    {
    }

    public function buildOne(ReadingDataModel $reading): ReadingDataOutput
    {
        $output = new ReadingDataOutput();
        $output->id = (int) $reading->id;
        $output->editionId = (int) $reading->edition->id;
        $output->status = $reading->status;
        $output->currentPosition = $reading->currentPosition;
        $output->stoppedAtPosition = $reading->stoppedAtPosition;
        $output->startedAt = DateDataTransformer::dateToString($reading->startedAt);
        $output->endedAt = DateDataTransformer::dateToString($reading->endedAt);
        $output->experience = array_sum(array_map(
            static fn (ExperienceGainDataModel $gain): int => $gain->amount,
            $this->readingXpEvaluator->evaluate($reading),
        ));
        $output->createdAt = DateDataTransformer::dateToString($reading->createdAt);
        $output->updatedAt = DateDataTransformer::dateToString($reading->updatedAt);

        return $output;
    }
}
