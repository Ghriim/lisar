<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Gamification;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use DateTimeImmutable;

interface ExperienceGainProviderGateway
{
    /**
     * The owner's experience in each stat they earned some in, added up in one query. A stat
     * absent from the answer has none.
     *
     * @return array<string, int> stat => experience
     */
    public function sumByStatForOwner(UserDataModel $owner): array;

    /** What the owner's mental arithmetic earned between two instants — from included, to excluded. */
    public function sumArithmeticForOwnerBetween(UserDataModel $owner, DateTimeImmutable $from, DateTimeImmutable $to): int;

    /**
     * What each of these sessions of mental arithmetic earned, in one query. A session absent
     * from the answer earned nothing.
     *
     * @param list<ArithmeticSessionDataModel> $sessions
     *
     * @return array<int, int> session id => experience
     */
    public function sumByArithmeticSession(array $sessions): array;
}
