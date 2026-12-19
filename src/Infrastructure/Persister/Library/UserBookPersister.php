<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\Gateway\Persister\Library\UserBookPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * Raises nothing: what is earned is the readings', and the database takes their gains with them
 * when a library book is deleted.
 *
 * @extends AbstractBaseMysqlPersister<UserBookDataModel>
 */
final class UserBookPersister extends AbstractBaseMysqlPersister implements UserBookPersisterGateway
{
    public function create(UserBookDataModel $userBook): UserBookDataModel
    {
        return $this->persistCreate($userBook);
    }

    public function update(UserBookDataModel $userBook): UserBookDataModel
    {
        return $this->persistUpdate($userBook);
    }

    public function delete(UserBookDataModel $userBook): void
    {
        $this->persistDelete($userBook);
    }
}
