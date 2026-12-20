<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A series of the common catalogue — a saga, a cycle: « Harry Potter », « Le Cycle de Dune ». It
 * groups books, not editions: a book belongs to one at most, at its volume number.
 */
#[ORM\Table(name: 'series')]
#[ORM\Index(name: 'series_name', columns: ['name'])]
#[ORM\Entity]
class SeriesDataModel implements DataModelInterface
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
