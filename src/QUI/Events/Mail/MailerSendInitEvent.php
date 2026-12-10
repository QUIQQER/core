<?php

namespace QUI\Events\Mail;

use QUI\Mail\Mailer;
use QUI\Mail\Queue;

final readonly class MailerSendInitEvent
{
    public function __construct(public Mailer | Queue $Sender)
    {
    }
}
