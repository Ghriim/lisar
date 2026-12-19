<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;

interface BookProviderGateway
{
    /** With its authors and editions. */
    public function findOneById(int $id): ?BookDataModel;

    /**
     * The catalogue's books whose title, an author's name or an edition's ISBN holds the search —
     * all of them when null or empty — by title, with their authors and editions.
     *
     * @return list<BookDataModel>
     */
    public function findAllForSearch(?string $search, int $limit, int $offset): array;

    /** How many books findAllForSearch matches, ignoring pagination. */
    public function countAllForSearch(?string $search): int;
}
