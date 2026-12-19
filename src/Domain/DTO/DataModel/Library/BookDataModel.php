<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A book of the common catalogue, shared by every reader: nobody owns it, and nobody edits it from
 * the website. It carries its title, its authors in the cover's order, and its editions — which
 * carry the rest: publisher, ISBN, pages, cover. The seed data fills it today; a third-party book
 * API will.
 */
#[ORM\Table(name: 'book')]
#[ORM\Index(name: 'book_title', columns: ['title'])]
#[ORM\Entity]
class BookDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 255)]
    public string $title;

    /** @var Collection<int, BookAuthorDataModel> one or more, in the cover's order */
    #[ORM\OneToMany(targetEntity: BookAuthorDataModel::class, mappedBy: 'book', cascade: ['persist'])]
    #[ORM\OrderBy(['position' => 'ASC'])]
    public Collection $authors;

    /** @var Collection<int, EditionDataModel> one or more */
    #[ORM\OneToMany(targetEntity: EditionDataModel::class, mappedBy: 'book', cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    public Collection $editions;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->authors = new ArrayCollection();
        $this->editions = new ArrayCollection();
    }
}
