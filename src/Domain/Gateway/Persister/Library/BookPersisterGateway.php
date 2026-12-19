<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;

interface BookPersisterGateway
{
    public function create(BookDataModel $book): BookDataModel;
}
