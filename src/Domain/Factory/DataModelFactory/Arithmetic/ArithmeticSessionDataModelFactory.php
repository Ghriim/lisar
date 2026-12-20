<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use DateTimeImmutable;

final readonly class ArithmeticSessionDataModelFactory
{
    /** A session at a level, started at that instant, nothing answered yet. */
    public function build(UserDataModel $owner, int $level, DateTimeImmutable $startedAt): ArithmeticSessionDataModel
    {
        $session = new ArithmeticSessionDataModel();
        $session->owner = $owner;
        $session->level = $level;
        $session->startedAt = $startedAt;

        return $session;
    }
}
