<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\DTO\DataModel\Training\WorkoutDataModel;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

use function sprintf;

/**
 * Written by the handlers of what earns experience only: it raises nothing.
 *
 * @extends AbstractBaseMysqlPersister<ExperienceGainDataModel>
 */
final class ExperienceGainPersister extends AbstractBaseMysqlPersister implements ExperienceGainPersisterGateway
{
    public function create(ExperienceGainDataModel $gain): ExperienceGainDataModel
    {
        return $this->persistCreate($gain);
    }

    public function deleteAllForTask(TaskDataModel $task): void
    {
        $this->deleteAllWhere('task', $task, static fn (ExperienceGainDataModel $gain): bool => $gain->task === $task);
    }

    public function deleteAllForHabitEntry(HabitEntryDataModel $entry): void
    {
        $this->deleteAllWhere('habitEntry', $entry, static fn (ExperienceGainDataModel $gain): bool => $gain->habitEntry === $entry);
    }

    public function deleteAllForWorkout(WorkoutDataModel $workout): void
    {
        $this->deleteAllWhere('workout', $workout, static fn (ExperienceGainDataModel $gain): bool => $gain->workout === $workout);
    }

    public function deleteAllForReading(ReadingDataModel $reading): void
    {
        $this->deleteAllWhere('reading', $reading, static fn (ExperienceGainDataModel $gain): bool => $gain->reading === $reading);
    }

    /** @param callable(ExperienceGainDataModel): bool $isLinked */
    private function deleteAllWhere(string $source, object $value, callable $isLinked): void
    {
        $this->entityManager->createQueryBuilder()
            ->delete(ExperienceGainDataModel::class, 'gain')
            ->andWhere(sprintf('gain.%s = :source', $source))
            ->setParameter('source', $value)
            ->getQuery()
            ->execute();

        // What the request had loaded of them is gone from the table: left in the identity map, a
        // later flush would write them back.
        foreach ($this->entityManager->getUnitOfWork()->getIdentityMap()[ExperienceGainDataModel::class] ?? [] as $loaded) {
            if ($loaded instanceof ExperienceGainDataModel && true === $isLinked($loaded)) {
                $this->entityManager->detach($loaded);
            }
        }
    }
}
