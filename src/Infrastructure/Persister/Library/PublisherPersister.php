<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\PublisherDataModel;
use App\Domain\Gateway\Persister\Library\PublisherPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * The seed data's only, until the third-party book API fills the catalogue.
 *
 * @extends AbstractBaseMysqlPersister<PublisherDataModel>
 */
final class PublisherPersister extends AbstractBaseMysqlPersister implements PublisherPersisterGateway
{
    public function create(PublisherDataModel $publisher): PublisherDataModel
    {
        return $this->persistCreate($publisher);
    }
}
