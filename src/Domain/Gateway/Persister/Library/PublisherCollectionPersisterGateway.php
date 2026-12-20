<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\PublisherCollectionDataModel;

interface PublisherCollectionPersisterGateway
{
    public function create(PublisherCollectionDataModel $publisherCollection): PublisherCollectionDataModel;
}
