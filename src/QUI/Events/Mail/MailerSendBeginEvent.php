<?php

namespace QUI\Events\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use QUI\Mail\Mailer;
use QUI\Mail\Queue;

final readonly class MailerSendBeginEvent
{
    public function __construct(
        public Mailer | Queue $Sender,
        public PHPMailer $PhpMailer
    ) {
    }
}
