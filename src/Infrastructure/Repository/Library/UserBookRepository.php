<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserBookDataModel>
 */
final class UserBookRepository extends ServiceEntityRepository implements UserBookProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserBookDataModel::class);
    }

    public function findOneById(int $id): ?UserBookDataModel
    {
        return $this->withEverything($this->createQueryBuilder('userBook'))
            ->andWhere('userBook.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllForOwner(UserDataModel $owner): array
    {
        /** @var list<UserBookDataModel> $userBooks */
        $userBooks = $this->withEverything($this->createQueryBuilder('userBook'))
            ->andWhere('userBook.owner = :owner')
            ->setParameter('owner', $owner)
            ->getQuery()
            ->getResult();

        // By the latest thing that happened to the reading it is shown by: a date across a collection,
        // which SQL would need a subquery per row for; the library is a few hundred rows at most.
        usort($userBooks, fn (UserBookDataModel $one, UserBookDataModel $other): int => [$this->latestOf($other), $other->id] <=> [$this->latestOf($one), $one->id]);

        return $userBooks;
    }

    public function findOneForOwnerAndBook(UserDataModel $owner, BookDataModel $book): ?UserBookDataModel
    {
        return $this->createQueryBuilder('userBook')
            ->andWhere('userBook.owner = :owner')
            ->andWhere('userBook.book = :book')
            ->setParameter('owner', $owner)
            ->setParameter('book', $book)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllRatingsForBook(BookDataModel $book): array
    {
        return array_map('intval', array_column(
            $this->createQueryBuilder('userBook')
                ->select('userBook.rating')
                ->andWhere('userBook.book = :book')
                ->andWhere('userBook.rating IS NOT NULL')
                ->setParameter('book', $book)
                ->getQuery()
                ->getScalarResult(),
            'rating',
        ));
    }

    /** When the reading the book is shown by last moved: its open one if any, its latest otherwise. */
    private function latestOf(UserBookDataModel $userBook): ?DateTimeImmutable
    {
        $shown = $userBook->readings->findFirst(static fn (int $key, ReadingDataModel $reading): bool => in_array($reading->status, ReadingStatusRegistry::OPEN, true))
            ?? $userBook->readings->first();

        return $shown instanceof ReadingDataModel ? $shown->endedAt ?? $shown->startedAt ?? $shown->createdAt : $userBook->createdAt;
    }

    /** Everything a library book is shown with. */
    private function withEverything(QueryBuilder $queryBuilder): QueryBuilder
    {
        return $queryBuilder
            ->innerJoin('userBook.owner', 'owner')
            ->addSelect('owner')
            ->innerJoin('userBook.book', 'book')
            ->addSelect('book')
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
            ->addSelect('narrator')
            ->innerJoin('userBook.edition', 'ownedEdition')
            ->addSelect('ownedEdition')
            ->leftJoin('ownedEdition.publisher', 'ownedPublisher')
            ->addSelect('ownedPublisher')
            ->leftJoin('userBook.shelves', 'shelf')
            ->addSelect('shelf')
            ->leftJoin('userBook.readings', 'reading')
            ->addSelect('reading')
            ->addOrderBy('bookAuthor.position', 'ASC')
            ->addOrderBy('secondaryGenre.name', 'ASC')
            ->addOrderBy('edition.id', 'ASC')
            ->addOrderBy('editionNarrator.position', 'ASC')
            ->addOrderBy('shelf.name', 'ASC')
            ->addOrderBy('reading.id', 'DESC');
    }
}
