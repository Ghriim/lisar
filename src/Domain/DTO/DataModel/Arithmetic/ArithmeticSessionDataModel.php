<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Arithmetic;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\User\UserDataModel;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A session of mental arithmetic: 60 seconds at one level, from the instant the server started
 * it. It is never closed: past its 60 seconds, it takes no more answers. It counts its answers as
 * they come, so that the history and the records read them without going through its calculations.
 */
#[ORM\Table(name: 'arithmetic_session')]
#[ORM\Index(name: 'arithmetic_session_owner_level', columns: ['owner_id', 'level'])]
#[ORM\Entity]
class ArithmeticSessionDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: UserDataModel::class)]
    #[ORM\JoinColumn(name: 'owner_id', nullable: false, onDelete: 'CASCADE')]
    public UserDataModel $owner;

    /** One of ArithmeticLevelRegistry::ALL. */
    #[ORM\Column(type: Types::SMALLINT)]
    public int $level;

    // The instant the server started it, in UTC: its 60 seconds count from here.
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public DateTimeImmutable $startedAt;

    #[ORM\Column]
    public int $rightAnswerCount = 0;

    // Right and wrong, within its 60 seconds.
    #[ORM\Column]
    public int $answerCount = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
