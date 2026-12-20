<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A genre of the common catalogue: « Science-fiction », « Histoire », « Jeunesse »… A book has one
 * primary genre, the one it will earn by — each genre is to carry an experience modifier —, and
 * secondary ones, to sort and search by.
 */
#[ORM\Table(name: 'genre')]
#[ORM\UniqueConstraint(name: 'genre_name', columns: ['name'])]
#[ORM\Entity]
class GenreDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 255)]
    public string $name;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
