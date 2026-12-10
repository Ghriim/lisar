<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;

interface ExperienceGainPersisterGateway
{
    public function create(ExperienceGainDataModel $gain): ExperienceGainDataModel;

    /** Takes back what a task earned: its gains, in one statement. */
    public function deleteAllForTask(TaskDataModel $task): void;

    /** Takes back what a kept habit day earned: its gains, in one statement. */
    public function deleteAllForHabitEntry(HabitEntryDataModel $entry): void;
}
