<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Habits;

use App\Domain\DTO\DataModel\Habits\HabitEntryDataModel;
use App\Domain\DTO\Event\Habits\HabitEntryCreatedEvent;
use App\Domain\DTO\Event\Habits\HabitEntryUpdatedEvent;
use App\Domain\Event\EventDispatcherInterface;
use App\Domain\Gateway\Persister\Habits\HabitEntryPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The one persister that dispatches when a handler writes through it: a tracker keeps a habit from
 * its handler, and that day earns like one kept by hand (domain-events.md, « The habits a tracker
 * keeps »).
 *
 * @extends AbstractBaseMysqlPersister<HabitEntryDataModel>
 */
final class HabitEntryPersister extends AbstractBaseMysqlPersister implements HabitEntryPersisterGateway
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
        parent::__construct($entityManager);
    }

    public function create(HabitEntryDataModel $entry): HabitEntryDataModel
    {
        $this->inTransaction(function () use ($entry): void {
            $this->persistCreate($entry);
            $this->eventDispatcher->dispatch(new HabitEntryCreatedEvent($entry));
        });

        return $entry;
    }

    public function update(HabitEntryDataModel $entry): HabitEntryDataModel
    {
        // Read before the flush forgets it: only the write that sets it keeps the day, only the one
        // that clears it unkeeps it.
        $wasKept = true === $this->originalValueOf($entry, 'isCompleted');
        $keeps = false === $wasKept && true === $entry->isCompleted;
        $unkeeps = true === $wasKept && false === $entry->isCompleted;

        $this->inTransaction(function () use ($entry, $keeps, $unkeeps): void {
            $this->persistUpdate($entry);
            $this->eventDispatcher->dispatch(new HabitEntryUpdatedEvent($entry, $keeps, $unkeeps));
        });

        return $entry;
    }
}
