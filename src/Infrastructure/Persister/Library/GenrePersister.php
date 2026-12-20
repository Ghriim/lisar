<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\GenreDataModel;
use App\Domain\Gateway\Persister\Library\GenrePersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * The seed data's only, until the third-party book API fills the catalogue.
 *
 * @extends AbstractBaseMysqlPersister<GenreDataModel>
 */
final class GenrePersister extends AbstractBaseMysqlPersister implements GenrePersisterGateway
{
    public function create(GenreDataModel $genre): GenreDataModel
    {
        return $this->persistCreate($genre);
    }
}
