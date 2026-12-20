<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\User\UserDataModel;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A book in a person's library: once per person and book. It carries the edition they own — whose
 * pages measure the readings — or want, their rating and review, their readings of it, one or more,
 * and the shelves it is on. Taking it out of the library takes its readings with it, and what they
 * earned, and takes it off its shelves.
 */
#[ORM\Table(name: 'user_book')]
#[ORM\UniqueConstraint(name: 'user_book_owner_book', columns: ['owner_id', 'book_id'])]
#[ORM\Entity]
class UserBookDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: UserDataModel::class)]
    #[ORM\JoinColumn(name: 'owner_id', nullable: false, onDelete: 'CASCADE')]
    public UserDataModel $owner;

    // A book in someone's library cannot leave the catalogue.
    #[ORM\ManyToOne(targetEntity: BookDataModel::class)]
    #[ORM\JoinColumn(name: 'book_id', nullable: false, onDelete: 'RESTRICT')]
    public BookDataModel $book;

    // Always one of the book's editions.
    #[ORM\ManyToOne(targetEntity: EditionDataModel::class)]
    #[ORM\JoinColumn(name: 'edition_id', nullable: false, onDelete: 'RESTRICT')]
    public EditionDataModel $edition;

    // From 1 to 10; null until given. Earns nothing.
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    public ?int $rating = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $review = null;

    /** @var Collection<int, ReadingDataModel> one or more, the latest first */
    #[ORM\OneToMany(targetEntity: ReadingDataModel::class, mappedBy: 'userBook', cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'DESC'])]
    public Collection $readings;

    /** @var Collection<int, ShelfDataModel> the owner's, by name */
    #[ORM\ManyToMany(targetEntity: ShelfDataModel::class)]
    #[ORM\JoinTable(name: 'user_book_shelf')]
    #[ORM\JoinColumn(name: 'user_book_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'shelf_id', onDelete: 'CASCADE')]
    #[ORM\OrderBy(['name' => 'ASC'])]
    public Collection $shelves;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->readings = new ArrayCollection();
        $this->shelves = new ArrayCollection();
    }
}
