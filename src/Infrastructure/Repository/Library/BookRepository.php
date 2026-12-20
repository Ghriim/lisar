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
        return $this->withEverything($this->createQueryBuilder('book'))
            ->andWhere('book.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllForSearch(?string $search, int $limit, int $offset): array
    {
        // The page is cut on the books first: cut on the joined rows, it would count an author or
        // an edition as a book.
        /** @var list<int> $ids */
        $ids = array_map('intval', array_column(
            $this->buildSearchQuery($search)
                ->select('book.id, book.title')
                ->distinct()
                ->orderBy('book.title', 'ASC')
                ->addOrderBy('book.id', 'ASC')
                ->setMaxResults($limit)
                ->setFirstResult($offset)
                ->getQuery()
                ->getScalarResult(),
            'id',
        ));
        if ([] === $ids) {
            return [];
        }

        return $this->withEverything($this->createQueryBuilder('book'))
            ->andWhere('book.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('book.title', 'ASC')
            ->addOrderBy('book.id', 'ASC')
            ->addOrderBy('bookAuthor.position', 'ASC')
            ->addOrderBy('secondaryGenre.name', 'ASC')
            ->addOrderBy('edition.id', 'ASC')
            ->addOrderBy('editionNarrator.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countAllForSearch(?string $search): int
    {
        return (int) $this->buildSearchQuery($search)
            ->select('COUNT(DISTINCT book.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function buildSearchQuery(?string $search): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('book');

        if (null !== $search && '' !== $search) {
            $queryBuilder
                ->leftJoin('book.authors', 'searchedBookAuthor')
                ->leftJoin('searchedBookAuthor.author', 'searchedAuthor')
                ->leftJoin('book.editions', 'searchedEdition')
                ->leftJoin('searchedEdition.narrators', 'searchedEditionNarrator')
                ->leftJoin('searchedEditionNarrator.narrator', 'searchedNarrator')
                ->andWhere('book.title LIKE :search OR searchedAuthor.name LIKE :search OR searchedNarrator.name LIKE :search OR searchedEdition.isbn LIKE :search OR searchedEdition.asin LIKE :search')
                ->setParameter('search', sprintf('%%%s%%', addcslashes($search, '%_\\')));
        }

        return $queryBuilder;
    }

    /** Everything a book is shown with: its authors in order, its genres, its series, its editions with their publishers, collections and narrators. */
    private function withEverything(QueryBuilder $queryBuilder): QueryBuilder
    {
        return $queryBuilder
            ->leftJoin('book.authors', 'bookAuthor')
            ->addSelect('bookAuthor')
            ->leftJoin('bookAuthor.author', 'author')
            ->addSelect('author')
            ->leftJoin('book.primaryGenre', 'primaryGenre')
            ->addSelect('primaryGenre')
            ->leftJoin('book.secondaryGenres', 'secondaryGenre')
            ->addSelect('secondaryGenre')
            ->leftJoin('book.series', 'series')
            ->addSelect('series')
            ->leftJoin('book.editions', 'edition')
            ->addSelect('edition')
            ->leftJoin('edition.publisher', 'publisher')
            ->addSelect('publisher')
            ->leftJoin('edition.collection', 'collection')
            ->addSelect('collection')
            ->leftJoin('edition.narrators', 'editionNarrator')
            ->addSelect('editionNarrator')
            ->leftJoin('editionNarrator.narrator', 'narrator')
            ->addSelect('narrator');
    }
}
