<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Library;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\Output\Library\UserBookDataOutput;

final readonly class UserBookOutputFactory
{
    public function __construct(
        private BookOutputFactory $bookOutputFactory,
        private ReadingOutputFactory $readingOutputFactory,
        private ShelfOutputFactory $shelfOutputFactory,
    ) {
    }

    /**
     * @param UserBookDataModel[] $userBooks
     *
     * @return list<UserBookDataOutput>
     */
    public function buildMany(array $userBooks): array
    {
        $outputs = [];
        foreach ($userBooks as $userBook) {
            $outputs[] = $this->buildOne($userBook);
        }

        return $outputs;
    }

    public function buildOne(UserBookDataModel $userBook): UserBookDataOutput
    {
        $output = new UserBookDataOutput();
        $output->id = (int) $userBook->id;
        $output->book = $this->bookOutputFactory->buildOne($userBook->book);
        $output->edition = $this->bookOutputFactory->buildEdition($userBook->edition);
        $output->rating = $userBook->rating;
        $output->review = $userBook->review;
        $output->shelves = $this->shelfOutputFactory->buildMany($userBook->shelves);

        // The latest first, whatever order the request added them in.
        $readings = $userBook->readings->toArray();
        usort($readings, static fn (ReadingDataModel $one, ReadingDataModel $other): int => $other->id <=> $one->id);
        foreach ($readings as $reading) {
            $output->readings[] = $this->readingOutputFactory->buildOne($reading);
        }

        $output->createdAt = DateDataTransformer::dateToString($userBook->createdAt);
        $output->updatedAt = DateDataTransformer::dateToString($userBook->updatedAt);

        return $output;
    }
}
