<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler;

use App\Domain\DTO\Event\EventInterface;
use App\Domain\Event\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Runs the handlers of an event in the request that raised it. Several handlers may listen to one
 * event: they run in the order the container lists them, and none of them may count on another.
 *
 * The handlers are only built on the first dispatch, not with the dispatcher: a handler may need a
 * persister that dispatches — the planned tasks' handler writes tasks — and building them all up
 * front would have that persister wait on its own dispatcher.
 */
final class SynchronousEventDispatcher implements EventDispatcherInterface
{
    /** @var array<class-string<EventInterface>, list<EventHandlerInterface>>|null */
    private ?array $handlersByEvent = null;

    /** @param iterable<EventHandlerInterface> $handlers */
    public function __construct(
        #[AutowireIterator(EventHandlerInterface::TAG)] private readonly iterable $handlers,
    ) {
    }

    public function dispatch(EventInterface $event): void
    {
        foreach ($this->handlersByEvent()[$event::class] ?? [] as $handler) {
            $handler->handle($event);
        }
    }

    /** @return array<class-string<EventInterface>, list<EventHandlerInterface>> */
    private function handlersByEvent(): array
    {
        if (null === $this->handlersByEvent) {
            $handlersByEvent = [];
            foreach ($this->handlers as $handler) {
                foreach ($handler::getSupportedEvents() as $eventClass) {
                    $handlersByEvent[$eventClass][] = $handler;
                }
            }
            $this->handlersByEvent = $handlersByEvent;
        }

        return $this->handlersByEvent;
    }
}
