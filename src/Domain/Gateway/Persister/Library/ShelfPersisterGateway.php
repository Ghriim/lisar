<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;

interface ShelfPersisterGateway
{
    public function create(ShelfDataModel $shelf): ShelfDataModel;

    public function update(ShelfDataModel $shelf): ShelfDataModel;

    /** Its books come off it, by the schema's cascade; none leaves the library. */
    public function delete(ShelfDataModel $shelf): void;
}
