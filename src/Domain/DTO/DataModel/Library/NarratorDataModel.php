<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A narrator of the common catalogue: a record of its own, for a narrator's page and a filter to
 * come. An audio edition names its narrators in order (EditionNarratorDataModel). An author who
 * reads their own book has a narrator record too.
 */
#[ORM\Table(name: 'narrator')]
#[ORM\Index(name: 'narrator_name', columns: ['name'])]
#[ORM\Entity]
class NarratorDataModel implements DataModelInterface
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
