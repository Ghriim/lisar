<?php

declare(strict_types=1);

namespace App\Domain\DTO\DataModel\Gamification;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Some experience earned in one stat. A stat's experience is the sum of its gains, and the global
 * level reads the sum of them all. A gain follows what earned it: an action taken back deletes
 * its gain, and nothing else ever takes experience away.
 *
 * A gain points at what earned it — a done task, a kept habit day, a finished workout, an ended
 * reading, a calculation answered right — so that taking the action back takes back exactly that gain. Deleting a task or a
 * habit day keeps the gain: what was done was done, and the link alone is cleared. Deleting a
 * workout or a reading takes its gains with it.
 */
#[ORM\Table(name: 'experience_gain')]
#[ORM\Index(name: 'experience_gain_owner_stat', columns: ['owner_id', 'stat'])]
#[ORM\Entity]
class ExperienceGainDataModel implements DataModelInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: UserDataModel::class)]
    #[ORM\JoinColumn(name: 'owner_id', nullable: false, onDelete: 'CASCADE')]
    public UserDataModel $owner;

    /** One of StatRegistry::ALL. */
    #[ORM\Column(length: 16)]
    public string $stat;

    // A whole number, above zero.
    #[ORM\Column]
    public int $amount;

    // The instant it was earned, in UTC.
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public DateTimeImmutable $earnedAt;

    // The done task that earned it; null when it came from something else, or the task is gone.
    #[ORM\ManyToOne(targetEntity: TaskDataModel::class)]
    #[ORM\JoinColumn(name: 'task_id', nullable: true, onDelete: 'SET NULL')]
    public ?TaskDataModel $task = null;

    // The kept habit day that earned it; null when it came from something else.
    #[ORM\ManyToOne(targetEntity: HabitEntryDataModel::class)]
    #[ORM\JoinColumn(name: 'habit_entry_id', nullable: true, onDelete: 'SET NULL')]
    public ?HabitEntryDataModel $habitEntry = null;

    // The finished workout that earned it; null when it came from something else. Deleting the
    // workout deletes its gains: a workout deleted takes back what it earned.
    #[ORM\ManyToOne(targetEntity: WorkoutDataModel::class)]
    #[ORM\JoinColumn(name: 'workout_id', nullable: true, onDelete: 'CASCADE')]
    public ?WorkoutDataModel $workout = null;

    // The ended reading that earned it; null when it came from something else. Deleting the
    // reading deletes its gains: a reading deleted takes back what it earned.
    #[ORM\ManyToOne(targetEntity: ReadingDataModel::class)]
    #[ORM\JoinColumn(name: 'reading_id', nullable: true, onDelete: 'CASCADE')]
    public ?ReadingDataModel $reading = null;

    // The calculation of mental arithmetic answered right that earned it; null when it came from
    // something else.
    #[ORM\ManyToOne(targetEntity: ArithmeticQuestionDataModel::class)]
    #[ORM\JoinColumn(name: 'arithmetic_question_id', nullable: true, onDelete: 'CASCADE')]
    public ?ArithmeticQuestionDataModel $arithmeticQuestion = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updatedAt = null;
}
