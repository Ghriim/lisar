<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A book of the common catalogue, shared by every reader: nobody owns it, and nobody edits it from
 * the website. The seed data fills it today; a third-party book API will. Its number of pages is
 * the one every reading of it is measured against, whatever the reader's edition.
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

    #[ORM\Column(length: 255)]
    public string $author;

    // Above zero.
    #[ORM\Column]
    public int $pageCount;

    #[ORM\Column(length: 512, nullable: true)]
    public ?string $coverUrl = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
