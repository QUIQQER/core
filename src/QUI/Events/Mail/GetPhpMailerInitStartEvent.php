<?php

namespace QUI\Events\Mail;

use PHPMailer\PHPMailer\PHPMailer;

final class GetPhpMailerInitStartEvent
{
    public function __construct(private ?PHPMailer $Mailer = null)
    {
    }

    public function getMailer(): ?PHPMailer
    {
        return $this->Mailer;
    }

    public function setMailer(?PHPMailer $Mailer): void
    {
        $this->Mailer = $Mailer;
    }
}
