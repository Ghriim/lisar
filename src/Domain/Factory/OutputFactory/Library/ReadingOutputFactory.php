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
    public function __construct(
        private BookOutputFactory $bookOutputFactory,
        private ReadingXpEvaluator $readingXpEvaluator,
    ) {
    }

    /**
     * @param ReadingDataModel[] $readings
     *
     * @return list<ReadingDataOutput>
     */
    public function buildMany(array $readings): array
    {
        $outputs = [];
        foreach ($readings as $reading) {
            $outputs[] = $this->buildOne($reading);
        }

        return $outputs;
    }

    public function buildOne(ReadingDataModel $reading): ReadingDataOutput
    {
        $output = new ReadingDataOutput();
        $output->id = (int) $reading->id;
        $output->book = $this->bookOutputFactory->buildOne($reading->book);
        $output->status = $reading->status;
        $output->currentPage = $reading->currentPage;
        $output->stoppedAtPage = $reading->stoppedAtPage;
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
