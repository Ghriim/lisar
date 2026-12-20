<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Provider\Arithmetic\ArithmeticSessionProviderGateway;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ArithmeticSessionDataModel>
 */
final class ArithmeticSessionRepository extends ServiceEntityRepository implements ArithmeticSessionProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArithmeticSessionDataModel::class);
    }

    /** @return list<ArithmeticSessionDataModel> */
    public function findPageForOwner(UserDataModel $owner, int $offset, int $limit): array
    {
        return $this->createQueryBuilder('session')
            ->andWhere('session.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('session.startedAt', 'DESC')
            ->addOrderBy('session.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countForOwner(UserDataModel $owner): int
    {
        return (int) $this->createQueryBuilder('session')
            ->select('COUNT(session.id)')
            ->andWhere('session.owner = :owner')
            ->setParameter('owner', $owner)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return array<int, int> */
    public function findRecordByLevelForOwner(UserDataModel $owner): array
    {
        $rows = $this->createQueryBuilder('session')
            ->select('session.level AS level', 'MAX(session.rightAnswerCount) AS record')
            ->andWhere('session.owner = :owner')
            ->setParameter('owner', $owner)
            ->groupBy('session.level')
            ->getQuery()
            ->getArrayResult();

        $records = [];
        foreach ($rows as $row) {
            $records[(int) $row['level']] = (int) $row['record'];
        }

        return $records;
    }
}
