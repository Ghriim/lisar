<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One author of a book, at its place on the cover: 0 first. A join with an order of its own, which
 * a plain many-to-many cannot keep.
 */
#[ORM\Table(name: 'book_author')]
#[ORM\UniqueConstraint(name: 'book_author_unique', columns: ['book_id', 'author_id'])]
#[ORM\Entity]
class BookAuthorDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: BookDataModel::class, inversedBy: 'authors')]
    #[ORM\JoinColumn(name: 'book_id', nullable: false, onDelete: 'CASCADE')]
    public BookDataModel $book;

    // An author with books cannot leave the catalogue.
    #[ORM\ManyToOne(targetEntity: AuthorDataModel::class)]
    #[ORM\JoinColumn(name: 'author_id', nullable: false, onDelete: 'RESTRICT')]
    public AuthorDataModel $author;

    #[ORM\Column]
    public int $position;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
