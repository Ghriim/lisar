<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;

interface BookProviderGateway
{
    public function findOneById(int $id): ?BookDataModel;

    /**
     * The catalogue's books whose title or author holds the search — all of them when null or
     * empty — by title.
     *
     * @return list<BookDataModel>
     */
    public function findAllForSearch(?string $search, int $limit, int $offset): array;

    /** How many books findAllForSearch matches, ignoring pagination. */
    public function countAllForSearch(?string $search): int;
}
