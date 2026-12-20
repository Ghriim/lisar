<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Library;

use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\Gateway\Provider\Library\EditionProviderGateway;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EditionDataModel>
 */
final class EditionRepository extends ServiceEntityRepository implements EditionProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EditionDataModel::class);
    }

    public function findOneById(int $id): ?EditionDataModel
    {
        return $this->createQueryBuilder('edition')
            ->innerJoin('edition.book', 'book')
            ->addSelect('book')
            ->leftJoin('edition.publisher', 'publisher')
            ->addSelect('publisher')
            ->leftJoin('edition.collection', 'collection')
            ->addSelect('collection')
            ->andWhere('edition.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
