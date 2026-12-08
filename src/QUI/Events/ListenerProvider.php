<?php

namespace QUI\Events;

use Closure;
use Psr\EventDispatcher\ListenerProviderInterface;
use QUI\System\Log;

use function is_callable;
use function ltrim;
use function strcasecmp;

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

    /**
     * @template T of object
     * @param class-string<T> $eventType
     * @param callable(T): mixed $listener
     */
    public function removeListener(string $eventType, callable $listener): void
    {
        foreach ($this->findRegistrations($eventType, $listener) as [$priority, $key]) {
            $this->removeRegistration($priority, $key);
        }
    }

    /**
     * @template T of object
     * @param class-string<T> $eventType
     * @param callable(T): mixed $listener
     */
    public function getListenerPriority(string $eventType, callable $listener): ?int
    {
        foreach ($this->findRegistrations($eventType, $listener) as [$priority]) {
            return $priority;
        }

        return null;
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

    /**
     * @template T of object
     * @param class-string<T> $eventType
     * @param callable(T): mixed $listener
     * @return iterable<array{int, int|string}>
     */
    private function findRegistrations(string $eventType, callable $listener): iterable
    {
        $eventType = ltrim($eventType, '\\');
        $Callback = Closure::fromCallable($listener);

        foreach ($this->listenersByPriority as $priority => $registrations) {
            foreach ($registrations as $key => $registration) {
                if (strcasecmp(ltrim($registration['eventType'], '\\'), $eventType) !== 0) {
                    continue;
                }

                $registeredListener = $registration['listener'];

                // Callable closures also compare equal across method strings, arrays and first-class callables.
                if (is_callable($registeredListener) && Closure::fromCallable($registeredListener) == $Callback) {
                    yield [$priority, $key];
                }
            }
        }
    }

    private function removeXmlListener(string $key): void
    {
        $priority = $this->xmlListeners[$key]['priority'];
        unset($this->xmlListeners[$key]);
        $this->removeRegistration($priority, $key);
    }

    private function removeRegistration(int $priority, int | string $key): void
    {
        unset($this->listenersByPriority[$priority][$key]);

        if (empty($this->listenersByPriority[$priority])) {
            unset($this->listenersByPriority[$priority]);
        }
    }
}
