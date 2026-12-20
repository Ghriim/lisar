<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\PublisherCollectionDataModel;
use App\Domain\Gateway\Persister\Library\PublisherCollectionPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * The seed data's only, until the third-party book API fills the catalogue.
 *
 * @extends AbstractBaseMysqlPersister<PublisherCollectionDataModel>
 */
final class PublisherCollectionPersister extends AbstractBaseMysqlPersister implements PublisherCollectionPersisterGateway
{
    public function create(PublisherCollectionDataModel $publisherCollection): PublisherCollectionDataModel
    {
        return $this->persistCreate($publisherCollection);
    }
}
