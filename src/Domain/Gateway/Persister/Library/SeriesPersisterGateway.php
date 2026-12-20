<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\SeriesDataModel;

interface SeriesPersisterGateway
{
    public function create(SeriesDataModel $series): SeriesDataModel;
}
