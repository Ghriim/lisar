<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\User\UserDataModel;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A shelf of a person's own, named as they like — « Vacances 2027 », « Prêtés à Julie » —, holding
 * books of their library: as many shelves per book as they like. It sorts, and earns nothing.
 * Deleting it takes no book away.
 */
#[ORM\Table(name: 'shelf')]
#[ORM\UniqueConstraint(name: 'shelf_owner_name', columns: ['owner_id', 'name'])]
#[ORM\Entity]
class ShelfDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: UserDataModel::class)]
    #[ORM\JoinColumn(name: 'owner_id', nullable: false, onDelete: 'CASCADE')]
    public UserDataModel $owner;

    // Once per owner.
    #[ORM\Column(length: 50)]
    public string $name;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
