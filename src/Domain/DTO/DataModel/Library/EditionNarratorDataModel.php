<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** One narrator of an audio edition, at its place in the credits: 0 first. */
#[ORM\Table(name: 'edition_narrator')]
#[ORM\UniqueConstraint(name: 'edition_narrator_unique', columns: ['edition_id', 'narrator_id'])]
#[ORM\Entity]
class EditionNarratorDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: EditionDataModel::class, inversedBy: 'narrators')]
    #[ORM\JoinColumn(name: 'edition_id', nullable: false, onDelete: 'CASCADE')]
    public EditionDataModel $edition;

    // A narrator with editions cannot leave the catalogue.
    #[ORM\ManyToOne(targetEntity: NarratorDataModel::class)]
    #[ORM\JoinColumn(name: 'narrator_id', nullable: false, onDelete: 'RESTRICT')]
    public NarratorDataModel $narrator;

    #[ORM\Column]
    public int $position;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
