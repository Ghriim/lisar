<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\Event\EventDispatcherInterface;
use App\Domain\Gateway\Persister\Library\ReadingPersisterGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @extends AbstractBaseMysqlPersister<ReadingDataModel>
 */
final class ReadingPersister extends AbstractBaseMysqlPersister implements ReadingPersisterGateway
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
        parent::__construct($entityManager);
    }

    public function create(ReadingDataModel $reading): ReadingDataModel
    {
        return $this->persistCreate($reading);
    }

    public function update(ReadingDataModel $reading): ReadingDataModel
    {
        // Read before the flush forgets them: how it ended, if it had, says whether this write
        // ends it, ends it otherwise, or reopens it.
        $wasStatus = $this->originalValueOf($reading, 'status');
        $wasStoppedAtPosition = $this->originalValueOf($reading, 'stoppedAtPosition');
        $wasEnded = in_array($wasStatus, ReadingStatusRegistry::ENDED, true);
        $isEnded = in_array($reading->status, ReadingStatusRegistry::ENDED, true);
        $endsOtherwise = true === $wasEnded && true === $isEnded
            && ($wasStatus !== $reading->status || $wasStoppedAtPosition !== $reading->stoppedAtPosition);

        $ends = (false === $wasEnded && true === $isEnded) || true === $endsOtherwise;
        $takesBack = (true === $wasEnded && false === $isEnded) || true === $endsOtherwise;

        $this->inTransaction(function () use ($reading, $ends, $takesBack): void {
            $this->persistUpdate($reading);
            $this->eventDispatcher->dispatch(new ReadingUpdatedEvent($reading, $ends, $takesBack));
        });

        return $reading;
    }

    public function delete(ReadingDataModel $reading): void
    {
        $reading->userBook->readings->removeElement($reading);
        $this->persistDelete($reading);
    }
}
