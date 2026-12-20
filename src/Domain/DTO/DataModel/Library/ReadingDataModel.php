<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Library;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One time through a book of a person's library, in one of its editions: chosen while it is open,
 * the one it was read in once it has ended. Reading it again is a new reading of the same library
 * book; the earlier ones stay as they were. Its position and stopping point are in its edition's
 * unit: pages on paper, minutes in audio.
 *
 * A reading earns when it ends, « Lu » or « Abandonné » (ReadingXpEvaluator), and takes it back
 * when it is reopened or deleted: deleting it deletes its gains.
 */
#[ORM\Table(name: 'reading')]
#[ORM\Index(name: 'reading_status', columns: ['status'])]
#[ORM\Entity]
class ReadingDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: UserBookDataModel::class, inversedBy: 'readings')]
    #[ORM\JoinColumn(name: 'user_book_id', nullable: false, onDelete: 'CASCADE')]
    public UserBookDataModel $userBook;

    // Changed at will while open (UpdateReadingEditionUseCase); the one it was read in once ended.
    #[ORM\ManyToOne(targetEntity: EditionDataModel::class)]
    #[ORM\JoinColumn(name: 'edition_id', nullable: false, onDelete: 'RESTRICT')]
    public EditionDataModel $edition;

    /** One of ReadingStatusRegistry::ALL. */
    #[ORM\Column(length: 16)]
    public string $status;

    // Where the person is, from 0 to its edition's length — a page, or a minute in audio; null until they say. It earns nothing.
    #[ORM\Column(nullable: true)]
    public ?int $currentPosition = null;

    // Where an abandoned reading stopped, from 1 to its edition's length less one — a page, or a minute in audio; null otherwise.
    #[ORM\Column(nullable: true)]
    public ?int $stoppedAtPosition = null;

    // The instant it was started, in UTC; null while « À lire ».
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $startedAt = null;

    // The instant it was read or abandoned, in UTC; null while open.
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $endedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
