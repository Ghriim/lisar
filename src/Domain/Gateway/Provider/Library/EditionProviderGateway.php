<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;

interface EditionProviderGateway
{
    /** With its book and publisher: whether it is the right book's is the validator's to say. */
    public function findOneById(int $id): ?EditionDataModel;
}
