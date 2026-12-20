<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\DTO\Event\Library\UserBookCreatedEvent;
use App\Domain\DTO\Event\Library\UserBookDeletedEvent;
use App\Domain\DTO\Event\Library\UserBookUpdatedEvent;
use App\Domain\Evaluator\Library\BookRatingEvaluator;
use App\Domain\Gateway\Persister\Library\BookPersisterGateway;
use App\Domain\Gateway\Provider\Library\UserBookProviderGateway;
use App\Infrastructure\EventHandler\EventHandlerInterface;
use LogicException;

use function count;
use function sprintf;

/**
 * A rating given, changed or taken back — the book leaving a library with its rating too — works
 * the book's community rating out again, from every rating it holds: BookRatingEvaluator gives the
 * average. A write that moves no rating moves nothing.
 */
final readonly class RefreshBookRatingEventHandler implements EventHandlerInterface
{
    public function __construct(
        private UserBookProviderGateway $userBookProviderGateway,
        private BookRatingEvaluator $bookRatingEvaluator,
        private BookPersisterGateway $bookPersisterGateway,
    ) {
    }

    public static function getSupportedEvents(): array
    {
        return [UserBookCreatedEvent::class, UserBookUpdatedEvent::class, UserBookDeletedEvent::class];
    }

    public function handle(EventInterface $event): void
    {
        $book = match (true) {
            $event instanceof UserBookCreatedEvent => null !== $event->userBook->rating ? $event->userBook->book : null,
            $event instanceof UserBookUpdatedEvent => true === $event->ratingChanged ? $event->userBook->book : null,
            $event instanceof UserBookDeletedEvent => true === $event->wasRated ? $event->book : null,
            default => throw new LogicException(sprintf('%s does not handle %s.', self::class, $event::class)),
        };

        if (null === $book) {
            return;
        }

        $this->refresh($book);
    }

    private function refresh(BookDataModel $book): void
    {
        $ratings = $this->userBookProviderGateway->findAllRatingsForBook($book);
        $book->ratingAverage = $this->bookRatingEvaluator->evaluate($ratings);
        $book->ratingCount = count($ratings);
        $this->bookPersisterGateway->update($book);
    }
}
