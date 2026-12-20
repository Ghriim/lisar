<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Provider\Library\ShelfProviderGateway;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShelfDataModel>
 */
final class ShelfRepository extends ServiceEntityRepository implements ShelfProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShelfDataModel::class);
    }

    public function findOneById(int $id): ?ShelfDataModel
    {
        return $this->createQueryBuilder('shelf')
            ->innerJoin('shelf.owner', 'owner')
            ->addSelect('owner')
            ->andWhere('shelf.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllForOwner(UserDataModel $owner): array
    {
        /* @var list<ShelfDataModel> */
        return $this->createQueryBuilder('shelf')
            ->andWhere('shelf.owner = :owner')
            ->setParameter('owner', $owner)
            ->addOrderBy('shelf.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAllForOwnerByIds(UserDataModel $owner, array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        /* @var list<ShelfDataModel> */
        return $this->createQueryBuilder('shelf')
            ->andWhere('shelf.owner = :owner')
            ->andWhere('shelf.id IN (:ids)')
            ->setParameter('owner', $owner)
            ->setParameter('ids', $ids)
            ->addOrderBy('shelf.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneForOwnerByName(UserDataModel $owner, string $name): ?ShelfDataModel
    {
        return $this->createQueryBuilder('shelf')
            ->andWhere('shelf.owner = :owner')
            ->andWhere('shelf.name = :name')
            ->setParameter('owner', $owner)
            ->setParameter('name', $name)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
