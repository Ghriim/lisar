<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\GenreDataModel;

interface GenrePersisterGateway
{
    public function create(GenreDataModel $genre): GenreDataModel;
}
