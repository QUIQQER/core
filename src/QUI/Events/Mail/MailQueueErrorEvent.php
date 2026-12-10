<?php

namespace QUI\Events\Mail;

final readonly class MailQueueErrorEvent
{
    /**
     * @param array<array-key, mixed> $entry
     */
    public function __construct(public array $entry)
    {
    }
}
