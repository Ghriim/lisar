<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;

interface BookPersisterGateway
{
    /** With its authors and editions, in the same flush. */
    public function create(BookDataModel $book): BookDataModel;

    public function update(BookDataModel $book): BookDataModel;
}
