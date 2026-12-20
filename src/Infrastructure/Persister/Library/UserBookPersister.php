<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Library;

use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\DTO\Event\Library\UserBookCreatedEvent;
use App\Domain\DTO\Event\Library\UserBookDeletedEvent;
use App\Domain\DTO\Event\Library\UserBookUpdatedEvent;
use App\Domain\Event\EventDispatcherInterface;
use App\Domain\Gateway\Persister\Library\UserBookPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Raises what moves the book's community rating. What is earned is the readings', and the database
 * takes their gains with them when a library book is deleted.
 *
 * @extends AbstractBaseMysqlPersister<UserBookDataModel>
 */
final class UserBookPersister extends AbstractBaseMysqlPersister implements UserBookPersisterGateway
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
        parent::__construct($entityManager);
    }

    public function create(UserBookDataModel $userBook): UserBookDataModel
    {
        $this->inTransaction(function () use ($userBook): void {
            $this->persistCreate($userBook);
            $this->eventDispatcher->dispatch(new UserBookCreatedEvent($userBook));
        });

        return $userBook;
    }

    public function update(UserBookDataModel $userBook): UserBookDataModel
    {
        // Read before the flush forgets it.
        $ratingChanged = $this->originalValueOf($userBook, 'rating') !== $userBook->rating;

        $this->inTransaction(function () use ($userBook, $ratingChanged): void {
            $this->persistUpdate($userBook);
            $this->eventDispatcher->dispatch(new UserBookUpdatedEvent($userBook, $ratingChanged));
        });

        return $userBook;
    }

    public function delete(UserBookDataModel $userBook): void
    {
        // Read before the delete: gone, it no longer says what it was rated.
        $book = $userBook->book;
        $wasRated = null !== $userBook->rating;

        $this->inTransaction(function () use ($userBook, $book, $wasRated): void {
            $this->persistDelete($userBook);
            $this->eventDispatcher->dispatch(new UserBookDeletedEvent($book, $wasRated));
        });
    }
}
