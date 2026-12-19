<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\PublisherDataModel;

interface PublisherPersisterGateway
{
    public function create(PublisherDataModel $publisher): PublisherDataModel;
}
