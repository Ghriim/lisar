<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use DateTimeImmutable;

final readonly class ReadingDataModelFactory
{
    /**
     * A book added to the person's library, « À lire » or « En cours » — started at that instant,
     * then.
     */
    public function build(UserDataModel $owner, BookDataModel $book, string $status, DateTimeImmutable $now): ReadingDataModel
    {
        $reading = new ReadingDataModel();
        $reading->owner = $owner;
        $reading->book = $book;
        $reading->status = $status;
        $reading->startedAt = ReadingStatusRegistry::READING === $status ? $now : null;

        return $reading;
    }
}
