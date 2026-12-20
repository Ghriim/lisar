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
 * the website. It carries its title, its summary, its authors in the cover's order, its genres, its series and
 * its editions — which carry the rest: publisher, collection, ISBN, pages, cover. The seed data
 * fills it today; a third-party book API will.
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

    // What the book is about, as the book APIs give it; null when they give none.
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $summary = null;

    /** @var Collection<int, BookAuthorDataModel> one or more, in the cover's order */
    #[ORM\OneToMany(targetEntity: BookAuthorDataModel::class, mappedBy: 'book', cascade: ['persist'])]
    #[ORM\OrderBy(['position' => 'ASC'])]
    public Collection $authors;

    // The genre it will earn by; null when the catalogue does not know it.
    #[ORM\ManyToOne(targetEntity: GenreDataModel::class)]
    #[ORM\JoinColumn(name: 'primary_genre_id', nullable: true, onDelete: 'RESTRICT')]
    public ?GenreDataModel $primaryGenre = null;

    // To sort and search by, never the primary genre: that one is not secondary to itself.
    /** @var Collection<int, GenreDataModel> by name */
    #[ORM\ManyToMany(targetEntity: GenreDataModel::class)]
    #[ORM\JoinTable(name: 'book_secondary_genre')]
    #[ORM\JoinColumn(name: 'book_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'genre_id', onDelete: 'RESTRICT')]
    #[ORM\OrderBy(['name' => 'ASC'])]
    public Collection $secondaryGenres;

    #[ORM\ManyToOne(targetEntity: SeriesDataModel::class)]
    #[ORM\JoinColumn(name: 'series_id', nullable: true, onDelete: 'RESTRICT')]
    public ?SeriesDataModel $series = null;

    // Its volume in the series, from 1; null outside a series, or when the series is not numbered.
    #[ORM\Column(nullable: true)]
    public ?int $seriesNumber = null;

    // The community's rating: the average of every rating its readers gave it, from 1 to 10, to one
    // decimal; null with none. Worked out again by RefreshBookRatingEventHandler at each rating.
    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    public ?float $ratingAverage = null;

    // How many readers rated it.
    #[ORM\Column(options: ['default' => 0])]
    public int $ratingCount = 0;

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
        $this->secondaryGenres = new ArrayCollection();
        $this->editions = new ArrayCollection();
    }
}
