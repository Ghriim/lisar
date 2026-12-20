<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;

interface UserBookProviderGateway
{
    /**
     * Whoever it belongs to, with everything its window shows — the book, its authors and editions,
     * the owned edition, the shelves, the readings: whether the caller may touch it is the validator's to say.
     */
    public function findOneById(int $id): ?UserBookDataModel;

    /**
     * The person's whole library, with everything its lines show: by their latest reading, the
     * latest ended, started or added first.
     *
     * @return list<UserBookDataModel>
     */
    public function findAllForOwner(UserDataModel $owner): array;

    /** The person's library book for that book, if it is in their library. */
    public function findOneForOwnerAndBook(UserDataModel $owner, BookDataModel $book): ?UserBookDataModel;

    /**
     * Every rating the book was given, one per reader who rated it.
     *
     * @return list<int>
     */
    public function findAllRatingsForBook(BookDataModel $book): array;
}
