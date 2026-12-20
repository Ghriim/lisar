<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Arithmetic;

use App\Domain\DTO\DataModel\DataModelInterface;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A calculation of a session, as it was put — « (12 + 7) × 3 » — and its result; then the answer
 * given, and whether it was right. A session asks one at a time: the next is drawn as this one is
 * answered.
 *
 * Numbers are held in tenths, as whole numbers: level 5 has one decimal, and a float would make
 * 0,1 + 0,2 wrong.
 */
#[ORM\Table(name: 'arithmetic_question')]
#[ORM\Entity]
class ArithmeticQuestionDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ArithmeticSessionDataModel::class)]
    #[ORM\JoinColumn(name: 'session_id', nullable: false, onDelete: 'CASCADE')]
    public ArithmeticSessionDataModel $session;

    // As shown: French decimal comma, « × », « ÷ » and « − ».
    #[ORM\Column(length: 64)]
    public string $expression;

    // The result, in tenths: 35 is 3,5.
    #[ORM\Column]
    public int $answerInTenths;

    // The answer given, in tenths, rounded to the nearest; null while unanswered.
    #[ORM\Column(nullable: true)]
    public ?int $givenAnswerInTenths = null;

    // Null while unanswered.
    #[ORM\Column(nullable: true)]
    public ?bool $isRight = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public DateTimeImmutable $askedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $answeredAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
