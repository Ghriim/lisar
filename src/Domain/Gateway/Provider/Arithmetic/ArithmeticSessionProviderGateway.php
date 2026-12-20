<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;

interface ArithmeticSessionProviderGateway
{
    /**
     * A page of the owner's sessions, the latest started first.
     *
     * @return list<ArithmeticSessionDataModel>
     */
    public function findPageForOwner(UserDataModel $owner, int $offset, int $limit): array;

    public function countForOwner(UserDataModel $owner): int;

    /**
     * The owner's record at each level they played: the most right answers in one session, in
     * one query. A level absent from the answer was never played.
     *
     * @return array<int, int> level => right answers
     */
    public function findRecordByLevelForOwner(UserDataModel $owner): array;
}
