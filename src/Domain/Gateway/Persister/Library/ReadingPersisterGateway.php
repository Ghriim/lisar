<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;

interface ReadingPersisterGateway
{
    /** A reading is created open, « À lire » or « En cours »: it raises nothing. */
    public function create(ReadingDataModel $reading): ReadingDataModel;

    public function update(ReadingDataModel $reading): ReadingDataModel;

    /** Deletes the reading and, in cascade, what it earned. */
    public function delete(ReadingDataModel $reading): void;
}
