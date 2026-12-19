<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\User\UserDataModel;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One person reading one book: two people reading the same book share the book, never the
 * reading. Reading a book again is a new reading; the earlier ones stay as they were.
 *
 * A reading earns when it ends, « Lu » or « Abandonné » (ReadingXpEvaluator), and takes it back
 * when it is reopened or deleted: deleting it deletes its gains.
 */
#[ORM\Table(name: 'reading')]
#[ORM\Index(name: 'reading_owner_status', columns: ['owner_id', 'status'])]
#[ORM\Entity]
class ReadingDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: UserDataModel::class)]
    #[ORM\JoinColumn(name: 'owner_id', nullable: false, onDelete: 'CASCADE')]
    public UserDataModel $owner;

    // A book read by someone cannot leave the catalogue.
    #[ORM\ManyToOne(targetEntity: BookDataModel::class)]
    #[ORM\JoinColumn(name: 'book_id', nullable: false, onDelete: 'RESTRICT')]
    public BookDataModel $book;

    /** One of ReadingStatusRegistry::ALL. */
    #[ORM\Column(length: 16)]
    public string $status;

    // Where the person is, from 0 to the book's pages; null until they say. It earns nothing.
    #[ORM\Column(nullable: true)]
    public ?int $currentPage = null;

    // The page an abandoned reading stopped at, from 1 to the book's pages less one; null otherwise.
    #[ORM\Column(nullable: true)]
    public ?int $stoppedAtPage = null;

    // The instant it was started, in UTC; null while « À lire ».
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $startedAt = null;

    // The instant it was read or abandoned, in UTC; null while open.
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $endedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
