<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\Gateway\Persister\Library\ShelfPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * Raises nothing: a shelf sorts, and nothing follows from it.
 *
 * @extends AbstractBaseMysqlPersister<ShelfDataModel>
 */
final class ShelfPersister extends AbstractBaseMysqlPersister implements ShelfPersisterGateway
{
    public function create(ShelfDataModel $shelf): ShelfDataModel
    {
        return $this->persistCreate($shelf);
    }

    public function update(ShelfDataModel $shelf): ShelfDataModel
    {
        return $this->persistUpdate($shelf);
    }

    public function delete(ShelfDataModel $shelf): void
    {
        $this->persistDelete($shelf);
    }
}
