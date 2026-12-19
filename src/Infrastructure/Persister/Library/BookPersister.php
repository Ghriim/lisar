<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\Gateway\Persister\Library\BookPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * The seed data's only, until the third-party book API fills the catalogue. A book goes in with its authors and its editions: they cascade.
 *
 * @extends AbstractBaseMysqlPersister<BookDataModel>
 */
final class BookPersister extends AbstractBaseMysqlPersister implements BookPersisterGateway
{
    public function create(BookDataModel $book): BookDataModel
    {
        return $this->persistCreate($book);
    }
}
