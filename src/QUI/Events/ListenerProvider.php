<?php

namespace QUI\Events;

use Psr\EventDispatcher\ListenerProviderInterface;

final class ListenerProvider implements ListenerProviderInterface
{
    /** @var array<int, list<array{eventType: class-string, listener: callable}>> */
    private array $listenersByPriority = [];

    /**
     * @template T of object
     * @param class-string<T> $eventType
     * @param callable(T): mixed $listener
     */
    public function addListener(string $eventType, callable $listener, int $priority): void
    {
        $this->listenersByPriority[$priority][] = [
            'eventType' => $eventType,
            'listener' => $listener
        ];

        ksort($this->listenersByPriority, SORT_NUMERIC);
    }

    /** @return iterable<callable> */
    public function getListenersForEvent(object $event): iterable
    {
        foreach ($this->listenersByPriority as $registrations) {
            foreach ($registrations as $registration) {
                $eventType = $registration['eventType'];

                if ($event instanceof $eventType) {
                    yield $registration['listener'];
                }
            }
        }
    }
}
