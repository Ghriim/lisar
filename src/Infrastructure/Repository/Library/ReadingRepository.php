<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReadingDataModel>
 */
final class ReadingRepository extends ServiceEntityRepository implements ReadingProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReadingDataModel::class);
    }

    public function findOneById(int $id): ?ReadingDataModel
    {
        return $this->createQueryBuilder('reading')
            ->innerJoin('reading.owner', 'owner')
            ->addSelect('owner')
            ->innerJoin('reading.book', 'book')
            ->addSelect('book')
            ->andWhere('reading.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllForOwner(UserDataModel $owner): array
    {
        return $this->createQueryBuilder('reading')
            ->innerJoin('reading.book', 'book')
            ->addSelect('book')
            ->andWhere('reading.owner = :owner')
            ->setParameter('owner', $owner)
            // The latest thing that happened to it: ended, else started, else added.
            ->addSelect('COALESCE(reading.endedAt, reading.startedAt, reading.createdAt) AS HIDDEN latest')
            ->orderBy('latest', 'DESC')
            ->addOrderBy('reading.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findOneOpenForOwnerAndBook(UserDataModel $owner, BookDataModel $book): ?ReadingDataModel
    {
        return $this->createQueryBuilder('reading')
            ->andWhere('reading.owner = :owner')
            ->andWhere('reading.book = :book')
            ->andWhere('reading.status IN (:open)')
            ->setParameter('owner', $owner)
            ->setParameter('book', $book)
            ->setParameter('open', ReadingStatusRegistry::OPEN)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
