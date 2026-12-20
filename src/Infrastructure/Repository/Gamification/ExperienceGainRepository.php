<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ExperienceGainDataModel>
 */
final class ExperienceGainRepository extends ServiceEntityRepository implements ExperienceGainProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExperienceGainDataModel::class);
    }

    /** @return array<string, int> */
    public function sumByStatForOwner(UserDataModel $owner): array
    {
        $rows = $this->createQueryBuilder('gain')
            ->select('gain.stat AS stat', 'SUM(gain.amount) AS experience')
            ->andWhere('gain.owner = :owner')
            ->setParameter('owner', $owner)
            ->groupBy('gain.stat')
            ->getQuery()
            ->getArrayResult();

        $sums = [];
        foreach ($rows as $row) {
            $sums[(string) $row['stat']] = (int) $row['experience'];
        }

        return $sums;
    }

    public function sumArithmeticForOwnerBetween(UserDataModel $owner, DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        return (int) $this->createQueryBuilder('gain')
            ->select('COALESCE(SUM(gain.amount), 0)')
            ->andWhere('gain.owner = :owner')
            ->andWhere('gain.arithmeticQuestion IS NOT NULL')
            ->andWhere('gain.earnedAt >= :from')
            ->andWhere('gain.earnedAt < :to')
            ->setParameter('owner', $owner)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return array<int, int> */
    public function sumByArithmeticSession(array $sessions): array
    {
        if ([] === $sessions) {
            return [];
        }

        $rows = $this->createQueryBuilder('gain')
            ->select('IDENTITY(question.session) AS session', 'SUM(gain.amount) AS experience')
            ->join('gain.arithmeticQuestion', 'question')
            ->andWhere('question.session IN (:sessions)')
            ->setParameter('sessions', $sessions)
            ->groupBy('question.session')
            ->getQuery()
            ->getArrayResult();

        $sums = [];
        foreach ($rows as $row) {
            $sums[(int) $row['session']] = (int) $row['experience'];
        }

        return $sums;
    }
}
