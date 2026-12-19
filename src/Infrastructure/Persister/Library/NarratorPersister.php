<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\NarratorDataModel;
use App\Domain\Gateway\Persister\Library\NarratorPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * The seed data's only, until the third-party book API fills the catalogue.
 *
 * @extends AbstractBaseMysqlPersister<NarratorDataModel>
 */
final class NarratorPersister extends AbstractBaseMysqlPersister implements NarratorPersisterGateway
{
    public function create(NarratorDataModel $narrator): NarratorDataModel
    {
        return $this->persistCreate($narrator);
    }
}
