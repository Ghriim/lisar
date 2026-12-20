<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;

final readonly class ShelfDataModelFactory
{
    /** A shelf of the person's own, empty. */
    public function build(UserDataModel $owner, string $name): ShelfDataModel
    {
        $shelf = new ShelfDataModel();
        $shelf->owner = $owner;
        $shelf->name = $name;

        return $shelf;
    }
}
