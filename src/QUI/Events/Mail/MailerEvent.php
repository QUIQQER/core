<?php

namespace QUI\Events\Mail;

use QUI\Mail\Mailer;

final readonly class MailerEvent
{
    public function __construct(public Mailer $Mailer)
    {
    }
}
