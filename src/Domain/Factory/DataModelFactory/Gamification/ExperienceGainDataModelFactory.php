<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Gamification;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use DateTimeImmutable;

/**
 * A gain, linked to what earned it so that taking the action back takes back exactly that gain.
 * The amount and the stat come from an XpEvaluator; this only puts them together.
 */
final readonly class ExperienceGainDataModelFactory
{
    public function buildForTask(TaskDataModel $task, string $stat, int $amount, DateTimeImmutable $earnedAt): ExperienceGainDataModel
    {
        $gain = $this->build($stat, $amount, $earnedAt);
        $gain->owner = $task->owner;
        $gain->task = $task;

        return $gain;
    }

    public function buildForHabitEntry(HabitEntryDataModel $entry, string $stat, int $amount, DateTimeImmutable $earnedAt): ExperienceGainDataModel
    {
        $gain = $this->build($stat, $amount, $earnedAt);
        $gain->owner = $entry->subscription->owner;
        $gain->habitEntry = $entry;

        return $gain;
    }

    public function buildForWorkout(WorkoutDataModel $workout, string $stat, int $amount, DateTimeImmutable $earnedAt): ExperienceGainDataModel
    {
        $gain = $this->build($stat, $amount, $earnedAt);
        $gain->owner = $workout->owner;
        $gain->workout = $workout;

        return $gain;
    }

    public function buildForReading(ReadingDataModel $reading, string $stat, int $amount, DateTimeImmutable $earnedAt): ExperienceGainDataModel
    {
        $gain = $this->build($stat, $amount, $earnedAt);
        $gain->owner = $reading->userBook->owner;
        $gain->reading = $reading;

        return $gain;
    }

    public function buildForArithmeticQuestion(ArithmeticQuestionDataModel $question, string $stat, int $amount, DateTimeImmutable $earnedAt): ExperienceGainDataModel
    {
        $gain = $this->build($stat, $amount, $earnedAt);
        $gain->owner = $question->session->owner;
        $gain->arithmeticQuestion = $question;

        return $gain;
    }

    private function build(string $stat, int $amount, DateTimeImmutable $earnedAt): ExperienceGainDataModel
    {
        $gain = new ExperienceGainDataModel();
        $gain->stat = $stat;
        $gain->amount = $amount;
        $gain->earnedAt = $earnedAt;

        return $gain;
    }
}
