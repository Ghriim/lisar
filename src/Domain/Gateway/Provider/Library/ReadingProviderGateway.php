<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;

interface ReadingProviderGateway
{
    /**
     * Whoever it belongs to, with its library book and all that one carries — the readings beside
     * it included: whether the caller may touch it is the validator's to say.
     */
    public function findOneById(int $id): ?ReadingDataModel;
}
