<?php

namespace QUI\Events;

use DOMElement;
use QUI\System\Log;
use QUI\Utils\Text\XML;
use Throwable;

/** @phpstan-type EventDefinition array{event: string, callback: string, package: string, priority: int} */
final class EventsXml
{
    private const DEFAULT_PRIORITY = 10;

    /** @return array{events: list<EventDefinition>, listeners: list<EventDefinition>} */
    public static function read(string $file, string $package, int $legacyDefaultPriority): array
    {
        $definitions = ['events' => [], 'listeners' => []];

        try {
            $elements = XML::getEventsFromXml($file);
        } catch (Throwable $Exception) {
            Log::writeDebugException($Exception);

            return $definitions;
        }

        foreach ($elements as $Element) {
            if (!$Element instanceof DOMElement) {
                continue;
            }

            $on = trim($Element->getAttribute('on'));
            $fire = trim($Element->getAttribute('fire'));
            $priority = $Element->getAttribute('priority');

            if ($Element->hasAttribute('listen')) {
                $eventType = ltrim(trim($Element->getAttribute('listen')), '\\');

                if (
                    $Element->hasAttribute('on')
                    || $eventType === ''
                    || !str_contains($fire, '::')
                ) {
                    Log::addWarning('Invalid typed event listener declaration', [
                        'file' => $file,
                        'line' => $Element->getLineNo()
                    ]);

                    continue;
                }

                $definitions['listeners'][] = [
                    'event' => $eventType,
                    'callback' => ltrim($fire, '\\'),
                    'package' => $package,
                    'priority' => trim($priority) === '' ? self::DEFAULT_PRIORITY : (int)$priority
                ];

                continue;
            }

            if ($on === '' || $fire === '') {
                continue;
            }

            $definitions['events'][] = [
                'event' => $on,
                'callback' => $fire,
                'package' => $package,
                'priority' => $priority ? (int)$priority : $legacyDefaultPriority
            ];
        }

        return $definitions;
    }
}
