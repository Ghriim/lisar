<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\AuthorDataModel;
use App\Domain\Gateway\Persister\Library\AuthorPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * The seed data's only, until the third-party book API fills the catalogue.
 *
 * @extends AbstractBaseMysqlPersister<AuthorDataModel>
 */
final class AuthorPersister extends AbstractBaseMysqlPersister implements AuthorPersisterGateway
{
    public function create(AuthorDataModel $author): AuthorDataModel
    {
        return $this->persistCreate($author);
    }
}
