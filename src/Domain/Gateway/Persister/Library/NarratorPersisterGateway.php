<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\NarratorDataModel;

interface NarratorPersisterGateway
{
    public function create(NarratorDataModel $narrator): NarratorDataModel;
}
