<?php

namespace QUI\Events\Mail;

use Exception;
use PHPMailer\PHPMailer\PHPMailer;
use QUI\Mail\Queue;

final class MailQueueSendErrorEvent
{
    public function __construct(
        public readonly Queue $Queue,
        public readonly ?PHPMailer $PhpMailer,
        public readonly Exception $Exception,
        private bool $handled = false
    ) {
    }

    public function isHandled(): bool
    {
        return $this->handled;
    }

    public function markAsHandled(): void
    {
        $this->handled = true;
    }
}
