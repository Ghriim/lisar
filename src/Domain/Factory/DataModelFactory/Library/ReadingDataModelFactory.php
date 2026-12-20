<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use DateTimeImmutable;

final readonly class ReadingDataModelFactory
{
    /** A book added to the person's library, with its first reading, in the edition they read it in — or want. */
    public function buildUserBook(UserDataModel $owner, BookDataModel $book, EditionDataModel $edition, string $status, DateTimeImmutable $now): UserBookDataModel
    {
        $userBook = new UserBookDataModel();
        $userBook->owner = $owner;
        $userBook->book = $book;
        $this->build($userBook, $edition, $status, $now);

        return $userBook;
    }

    /**
     * A reading of a library book, in one of its editions, added to its readings: « Envie »,
     * « À lire » or « En cours » — started at that instant, then.
     */
    public function build(UserBookDataModel $userBook, EditionDataModel $edition, string $status, DateTimeImmutable $now): ReadingDataModel
    {
        $reading = new ReadingDataModel();
        $reading->userBook = $userBook;
        $reading->edition = $edition;
        $reading->status = $status;
        $reading->startedAt = ReadingStatusRegistry::READING === $status ? $now : null;
        $userBook->readings->add($reading);

        return $reading;
    }
}
