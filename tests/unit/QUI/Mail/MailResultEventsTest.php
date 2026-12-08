<?php

namespace QUI\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\TestCase;
use QUI;
use QUI\Config;
use QUI\Events\Mail\GetPhpMailerInitStartEvent;
use QUI\Events\Mail\MailQueueSendErrorEvent;
use QUI\Events\Mail\MailSendErrorEvent;
use QUI\Events\Manager as EventsManager;
use ReflectionMethod;
use RuntimeException;

class MailResultEventsTest extends TestCase
{
    private ?Config $OriginalConfig;
    private ?EventsManager $OriginalEvents;
    private bool $originalDisableMailSending;

    protected function setUp(): void
    {
        $this->OriginalConfig = QUI::$Conf;
        $this->OriginalEvents = QUI::$Events;
        $this->originalDisableMailSending = Mailer::$DISABLE_MAIL_SENDING;

        QUI::$Conf = $this->createStub(Config::class);
        QUI::$Conf->method('get')->willReturn(false);
        QUI::$Events = $this->createMock(EventsManager::class);
        Mailer::$DISABLE_MAIL_SENDING = false;
    }

    protected function tearDown(): void
    {
        QUI::$Conf = $this->OriginalConfig;
        QUI::$Events = $this->OriginalEvents;
        Mailer::$DISABLE_MAIL_SENDING = $this->originalDisableMailSending;
    }

    public function testTypedMailerListenerCanReplaceTheFirstLegacyMailer(): void
    {
        $First = new PHPMailer();
        $Later = new PHPMailer();
        $Replacement = new PHPMailer();
        QUI::$Events->expects(self::once())->method('fireEvent')->with('getPhpMailerInitStart')
            ->willReturn([false, $First, $Later]);
        QUI::$Events->expects(self::once())->method('dispatch')->willReturnCallback(
            static function (GetPhpMailerInitStartEvent $Event) use ($First, $Replacement): GetPhpMailerInitStartEvent {
                self::assertSame($First, $Event->getMailer());
                $Event->setMailer($Replacement);

                return $Event;
            }
        );

        self::assertSame($Replacement, (new Manager())->getPHPMailer());
    }

    public function testTypedSendErrorListenerSeesWhenALegacyListenerHandledTheError(): void
    {
        $Failure = new RuntimeException('Simulated mail failure');
        $PhpMailer = $this->createPartialMock(PHPMailer::class, ['send']);
        $PhpMailer->expects(self::once())->method('send')->willThrowException($Failure);
        $Mailer = $this->getMockBuilder(Mailer::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRenderedBody'])
            ->getMock();
        $Mailer->method('getRenderedBody')->willReturn('Test body');
        $Mailer->setAttribute('subject', 'Test mail');
        QUI::$Events->method('fireEvent')->willReturnCallback(
            static fn(string $name): array => $name === 'onMailSendError' ? [false, 'sent'] : []
        );
        QUI::$Events->expects(self::once())->method('dispatch')->willReturnCallback(
            static function (MailSendErrorEvent $Event) use ($Mailer, $PhpMailer, $Failure): MailSendErrorEvent {
                self::assertSame($Mailer, $Event->Mailer);
                self::assertSame($PhpMailer, $Event->PhpMailer);
                self::assertSame($Failure, $Event->Exception);
                self::assertTrue($Event->isHandled());

                return $Event;
            }
        );

        self::assertTrue($Mailer->send($PhpMailer));
    }

    public function testTypedQueueListenerCanHandleAnErrorBeforeMailerInitialization(): void
    {
        $Failure = new RuntimeException('Simulated queue failure');
        $Queue = $this->createPartialMock(Queue::class, ['markAsSendingAndIncreaseRetry']);
        $Queue->expects(self::once())->method('markAsSendingAndIncreaseRetry')->willThrowException($Failure);
        QUI::$Events->method('fireEvent')->willReturn([false]);
        QUI::$Events->expects(self::once())->method('dispatch')->willReturnCallback(
            static function (MailQueueSendErrorEvent $Event) use ($Queue, $Failure): MailQueueSendErrorEvent {
                self::assertSame($Queue, $Event->Queue);
                self::assertNull($Event->PhpMailer);
                self::assertSame($Failure, $Event->Exception);
                self::assertFalse($Event->isHandled());
                $Event->markAsHandled();

                return $Event;
            }
        );

        $sendMail = new ReflectionMethod(Queue::class, 'sendMail');
        self::assertTrue($sendMail->invoke($Queue, ['id' => 1, 'mailto' => '["recipient@example.invalid"]']));
    }
}
