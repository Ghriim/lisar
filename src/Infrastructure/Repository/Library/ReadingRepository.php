<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\Gateway\Provider\Library\ReadingProviderGateway;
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
        return $this->createQueryBuilder('target')
            ->innerJoin('target.userBook', 'userBook')
            ->addSelect('userBook')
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
            ->leftJoin('userBook.readings', 'reading')
            ->addSelect('reading')
            ->andWhere('target.id = :id')
            ->setParameter('id', $id)
            ->addOrderBy('bookAuthor.position', 'ASC')
            ->addOrderBy('secondaryGenre.name', 'ASC')
            ->addOrderBy('edition.id', 'ASC')
            ->addOrderBy('editionNarrator.position', 'ASC')
            ->addOrderBy('reading.id', 'DESC')
            ->getQuery()
            ->getOneOrNullResult();
    }
}
