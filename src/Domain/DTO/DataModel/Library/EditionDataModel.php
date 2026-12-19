<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One edition of a book: its publisher, its ISBN, its number of pages, its cover. The edition a
 * person owns is what their readings of the book are measured against.
 */
#[ORM\Table(name: 'edition')]
#[ORM\UniqueConstraint(name: 'edition_isbn', columns: ['isbn'])]
#[ORM\Entity]
class EditionDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: BookDataModel::class, inversedBy: 'editions')]
    #[ORM\JoinColumn(name: 'book_id', nullable: false, onDelete: 'CASCADE')]
    public BookDataModel $book;

    // Null when the catalogue does not know it.
    #[ORM\ManyToOne(targetEntity: PublisherDataModel::class)]
    #[ORM\JoinColumn(name: 'publisher_id', nullable: true, onDelete: 'RESTRICT')]
    public ?PublisherDataModel $publisher = null;

    // ISBN-13, digits only; null for an edition that has none, as old ones may not.
    #[ORM\Column(length: 13, nullable: true)]
    public ?string $isbn = null;

    // Above zero.
    #[ORM\Column]
    public int $pageCount;

    #[ORM\Column(length: 512, nullable: true)]
    public ?string $coverUrl = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
