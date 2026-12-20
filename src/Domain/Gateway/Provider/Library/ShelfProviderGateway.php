<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;

interface ShelfProviderGateway
{
    /** Whoever it belongs to: whether the caller may touch it is the validator's to say. */
    public function findOneById(int $id): ?ShelfDataModel;

    /**
     * The person's shelves, by name.
     *
     * @return list<ShelfDataModel>
     */
    public function findAllForOwner(UserDataModel $owner): array;

    /**
     * Those of the ids that are the person's shelves: an id unknown, or someone else's, is left out.
     *
     * @param list<int> $ids
     *
     * @return list<ShelfDataModel>
     */
    public function findAllForOwnerByIds(UserDataModel $owner, array $ids): array;

    /** The person's shelf of that name, if any — the database's collation says what « same » is. */
    public function findOneForOwnerByName(UserDataModel $owner, string $name): ?ShelfDataModel;
}
