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
 * One edition of a book, on paper or audio: its publisher, its identifiers, its length, its cover.
 * A print edition is measured in pages, an audio one in minutes and read by its narrators. The
 * edition a reading is read in is what it is measured against.
 */
#[ORM\Table(name: 'edition')]
#[ORM\UniqueConstraint(name: 'edition_isbn', columns: ['isbn'])]
#[ORM\UniqueConstraint(name: 'edition_asin', columns: ['asin'])]
#[ORM\Entity]
class EditionDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: BookDataModel::class, inversedBy: 'editions')]
    #[ORM\JoinColumn(name: 'book_id', nullable: false, onDelete: 'CASCADE')]
    public BookDataModel $book;

    /** One of EditionFormatRegistry::ALL. */
    #[ORM\Column(length: 16, options: ['default' => 'print'])]
    public string $format;

    // Null when the catalogue does not know it.
    #[ORM\ManyToOne(targetEntity: PublisherDataModel::class)]
    #[ORM\JoinColumn(name: 'publisher_id', nullable: true, onDelete: 'RESTRICT')]
    public ?PublisherDataModel $publisher = null;

    // One of its publisher's collections; null outside one.
    #[ORM\ManyToOne(targetEntity: PublisherCollectionDataModel::class)]
    #[ORM\JoinColumn(name: 'collection_id', nullable: true, onDelete: 'RESTRICT')]
    public ?PublisherCollectionDataModel $collection = null;

    // Its number in the collection, from 1; null outside one, or when the collection is not numbered.
    #[ORM\Column(nullable: true)]
    public ?int $collectionNumber = null;

    // ISBN-13, digits only; null for an edition that has none, as old ones and many audio ones may not.
    #[ORM\Column(length: 13, nullable: true)]
    public ?string $isbn = null;

    // Amazon's identifier, which the audio catalogues go by; null for most print editions.
    #[ORM\Column(length: 10, nullable: true)]
    public ?string $asin = null;

    // A print edition's length, above zero. An audio edition may carry one too, theoretical: the
    // pages of the book on paper, what it earns by — never shown, never measured against.
    #[ORM\Column(nullable: true)]
    public ?int $pageCount = null;

    // An audio edition's length, above zero; null for a print one.
    #[ORM\Column(nullable: true)]
    public ?int $durationMinutes = null;

    /** @var Collection<int, EditionNarratorDataModel> an audio edition's, in the credits' order */
    #[ORM\OneToMany(targetEntity: EditionNarratorDataModel::class, mappedBy: 'edition', cascade: ['persist'])]
    #[ORM\OrderBy(['position' => 'ASC'])]
    public Collection $narrators;

    #[ORM\Column(length: 512, nullable: true)]
    public ?string $coverUrl = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->narrators = new ArrayCollection();
    }
}
