<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;

interface ReadingProviderGateway
{
    /** Whoever it belongs to, with its book: whether the caller may touch it is the validator's to say. */
    public function findOneById(int $id): ?ReadingDataModel;

    /**
     * The person's whole library, with the books: the latest started, added or ended first.
     *
     * @return list<ReadingDataModel>
     */
    public function findAllForOwner(UserDataModel $owner): array;

    /** The person's reading of that book still « À lire » or « En cours », if any. */
    public function findOneOpenForOwnerAndBook(UserDataModel $owner, BookDataModel $book): ?ReadingDataModel;
}
