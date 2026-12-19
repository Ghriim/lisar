<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\AuthorDataModel;

interface AuthorPersisterGateway
{
    public function create(AuthorDataModel $author): AuthorDataModel;
}
