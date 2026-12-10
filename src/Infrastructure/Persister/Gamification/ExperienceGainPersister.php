<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Gamification;

use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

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
        $this->entityManager->createQueryBuilder()
            ->delete(ExperienceGainDataModel::class, 'gain')
            ->andWhere('gain.task = :task')
            ->setParameter('task', $task)
            ->getQuery()
            ->execute();

        // What the request had loaded of them is gone from the table: left in the identity map, a
        // later flush would write them back.
        foreach ($this->entityManager->getUnitOfWork()->getIdentityMap()[ExperienceGainDataModel::class] ?? [] as $loaded) {
            if ($loaded instanceof ExperienceGainDataModel && $loaded->task === $task) {
                $this->entityManager->detach($loaded);
            }
        }
    }
}
