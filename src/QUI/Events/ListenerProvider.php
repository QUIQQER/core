<?php

namespace QUI\Events;

use Psr\EventDispatcher\ListenerProviderInterface;
use QUI\System\Log;

/** @phpstan-import-type EventDefinition from EventsXml */
final class ListenerProvider implements ListenerProviderInterface
{
    /** @var array<int, array<int|string, array{eventType: string, listener: callable|string}>> */
    private array $listenersByPriority = [];

    /** @var array<string, EventDefinition> */
    private array $xmlListeners = [];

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

    /** @param EventDefinition $definition */
    public function addXmlListener(array $definition): void
    {
        $key = serialize([
            $definition['package'],
            strtolower($definition['event']),
            strtolower($definition['callback'])
        ]);

        if (isset($this->xmlListeners[$key])) {
            $this->removeXmlListener($key);
        }

        $this->xmlListeners[$key] = $definition;
        $this->listenersByPriority[$definition['priority']][$key] = [
            'eventType' => $definition['event'],
            'listener' => $definition['callback']
        ];

        ksort($this->listenersByPriority, SORT_NUMERIC);
    }

    /** @return list<EventDefinition> */
    public function getXmlListeners(): array
    {
        return array_values($this->xmlListeners);
    }

    public function removeXmlListeners(?string $package = null): void
    {
        foreach ($this->xmlListeners as $key => $definition) {
            if ($package === null || $definition['package'] === $package) {
                $this->removeXmlListener($key);
            }
        }
    }

    /** @return iterable<callable> */
    public function getListenersForEvent(object $event): iterable
    {
        foreach ($this->listenersByPriority as $registrations) {
            foreach ($registrations as $registration) {
                $eventType = $registration['eventType'];

                if (!$event instanceof $eventType) {
                    continue;
                }

                $listener = $registration['listener'];

                if (!is_callable($listener)) {
                    Log::addWarning('Typed event listener is not callable', [
                        'event' => $eventType,
                        'callback' => $listener
                    ]);

                    continue;
                }

                yield $listener;
            }
        }
    }

    private function removeXmlListener(string $key): void
    {
        $priority = $this->xmlListeners[$key]['priority'];

        unset($this->xmlListeners[$key], $this->listenersByPriority[$priority][$key]);

        if ($this->listenersByPriority[$priority] === []) {
            unset($this->listenersByPriority[$priority]);
        }
    }
}
