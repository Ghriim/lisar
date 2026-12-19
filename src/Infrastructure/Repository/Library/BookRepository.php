<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\Gateway\Provider\Library\BookProviderGateway;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

use function sprintf;

/**
 * @extends ServiceEntityRepository<BookDataModel>
 */
final class BookRepository extends ServiceEntityRepository implements BookProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BookDataModel::class);
    }

    public function findOneById(int $id): ?BookDataModel
    {
        return $this->find($id);
    }

    public function findAllForSearch(?string $search, int $limit, int $offset): array
    {
        return $this->buildSearchQuery($search)
            ->orderBy('book.title', 'ASC')
            ->addOrderBy('book.id', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    public function countAllForSearch(?string $search): int
    {
        return (int) $this->buildSearchQuery($search)
            ->select('COUNT(book.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function buildSearchQuery(?string $search): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('book');

        if (null !== $search && '' !== $search) {
            $queryBuilder
                ->andWhere('book.title LIKE :search OR book.author LIKE :search')
                ->setParameter('search', sprintf('%%%s%%', addcslashes($search, '%_\\')));
        }

        return $queryBuilder;
    }
}
