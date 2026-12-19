<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;

interface UserBookPersisterGateway
{
    /** With its first reading, open: it raises nothing. */
    public function create(UserBookDataModel $userBook): UserBookDataModel;

    /** The edition, the rating, the review: none of them moves what was earned. */
    public function update(UserBookDataModel $userBook): UserBookDataModel;

    /** Deletes it and, in cascade, its readings and what they earned. */
    public function delete(UserBookDataModel $userBook): void;
}
