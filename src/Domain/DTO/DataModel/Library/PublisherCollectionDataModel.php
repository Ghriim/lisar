<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A publisher's collection: « Folio » at Gallimard, « 10 choses que vous aimeriez savoir sur… » at
 * Quanto. It groups editions, not books: the same book is in a collection at one house and not at
 * another. Named so as not to be read as a Doctrine collection.
 */
#[ORM\Table(name: 'publisher_collection')]
#[ORM\UniqueConstraint(name: 'publisher_collection_name', columns: ['publisher_id', 'name'])]
#[ORM\Entity]
class PublisherCollectionDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    // A publisher with collections cannot leave the catalogue.
    #[ORM\ManyToOne(targetEntity: PublisherDataModel::class)]
    #[ORM\JoinColumn(name: 'publisher_id', nullable: false, onDelete: 'RESTRICT')]
    public PublisherDataModel $publisher;

    #[ORM\Column(length: 255)]
    public string $name;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
