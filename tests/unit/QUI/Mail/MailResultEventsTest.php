<?php

namespace QUI\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use QUI;
use QUI\Config;
use QUI\Events\Mail\GetPhpMailerInitStartEvent;
use QUI\Events\Mail\MailQueueSendErrorEvent;
use QUI\Events\Mail\MailSendErrorEvent;
use QUI\Events\Mail\MailerSendBeginEvent;
use QUI\Events\Mail\MailerSendEvent;
use QUI\Events\Mail\MailerSendInitEvent;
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
        QUI::$Events = $this->createPartialMock(EventsManager::class, ['fireEvent']);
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
        QUI::$Events->addListener(
            GetPhpMailerInitStartEvent::class,
            static function (GetPhpMailerInitStartEvent $Event) use ($First, $Replacement): void {
                self::assertSame($First, $Event->getMailer());
                $Event->setMailer($Replacement);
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
        $seen = false;
        QUI::$Events->addListener(
            MailSendErrorEvent::class,
            static function (MailSendErrorEvent $Event) use ($Mailer, $PhpMailer, $Failure, &$seen): void {
                self::assertSame($Mailer, $Event->Mailer);
                self::assertSame($PhpMailer, $Event->PhpMailer);
                self::assertSame($Failure, $Event->Exception);
                self::assertTrue($Event->isHandled());
                $seen = true;
            }
        );

        self::assertTrue($Mailer->send($PhpMailer));
        self::assertTrue($seen);
    }

    public function testTypedQueueListenerCanHandleAnErrorBeforeMailerInitialization(): void
    {
        $Failure = new RuntimeException('Simulated queue failure');
        $Queue = $this->createPartialMock(Queue::class, ['markAsSendingAndIncreaseRetry']);
        $Queue->expects(self::once())->method('markAsSendingAndIncreaseRetry')->willThrowException($Failure);
        QUI::$Events->method('fireEvent')->willReturn([false]);
        QUI::$Events->addListener(
            MailQueueSendErrorEvent::class,
            static function (MailQueueSendErrorEvent $Event) use ($Queue, $Failure): void {
                self::assertSame($Queue, $Event->Queue);
                self::assertNull($Event->PhpMailer);
                self::assertSame($Failure, $Event->Exception);
                self::assertFalse($Event->isHandled());
                $Event->markAsHandled();
            }
        );

        $sendMail = new ReflectionMethod(Queue::class, 'sendMail');
        self::assertTrue($sendMail->invoke($Queue, ['id' => 1, 'mailto' => '["recipient@example.invalid"]']));
    }

    #[DataProvider('sendPaths')]
    public function testTypedSendEventsFollowTheLegacyHooks(bool $queued): void
    {
        $calls = [];
        $PhpMailer = $this->createPartialMock(PHPMailer::class, ['send']);
        $PhpMailer->expects(self::once())->method('send')->willReturnCallback(
            static function () use (&$calls): bool {
                $calls[] = ['send'];

                return true;
            }
        );
        QUI::$Events->expects(self::exactly(3))->method('fireEvent')->willReturnCallback(
            static function (string $name, array $args) use (&$calls): array {
                $calls[] = [$name, ...$args];

                return [];
            }
        );

        $eventTypes = [MailerSendInitEvent::class, MailerSendBeginEvent::class, MailerSendEvent::class];
        foreach ($eventTypes as $eventType) {
            QUI::$Events->addListener(
                $eventType,
                static function (MailerSendInitEvent | MailerSendBeginEvent | MailerSendEvent $Event) use (&$calls): void {
                    if ($Event instanceof MailerSendInitEvent) {
                        $calls[] = [$Event::class, $Event->Sender];

                        return;
                    }

                    $calls[] = [$Event::class, $Event->Sender, $Event->PhpMailer];
                }
            );
        }

        if ($queued) {
            $Sender = $this->createPartialMock(Queue::class, ['markAsSendingAndIncreaseRetry']);
            $Sender->method('markAsSendingAndIncreaseRetry')->willReturn(1);
            $OriginalMailManager = QUI::$MailManager;
            QUI::$MailManager = $this->createStub(Manager::class);
            QUI::$MailManager->method('getPHPMailer')->willReturn($PhpMailer);

            try {
                $sendMail = new ReflectionMethod(Queue::class, 'sendMail');
                self::assertTrue($sendMail->invoke($Sender, [
                    'id' => 1,
                    'mailto' => '["recipient@example.invalid"]',
                    'replyto' => '[]',
                    'cc' => '[]',
                    'bcc' => '[]',
                    'ishtml' => false,
                    'from' => 'sender@example.invalid',
                    'fromName' => 'Sender',
                    'subject' => 'Test mail',
                ]));
            } finally {
                QUI::$MailManager = $OriginalMailManager;
            }
        } else {
            $Sender = $this->createPartialMock(Mailer::class, ['getRenderedBody']);
            $Sender->method('getRenderedBody')->willReturn('Test body');
            $Sender->setAttribute('subject', 'Test mail');
            self::assertTrue($Sender->send($PhpMailer));
        }

        self::assertSame([
            ['mailerSendInit', $Sender],
            [MailerSendInitEvent::class, $Sender],
            ['mailerSendBegin', $Sender, $PhpMailer],
            [MailerSendBeginEvent::class, $Sender, $PhpMailer],
            ['mailerSend', $Sender, $PhpMailer],
            [MailerSendEvent::class, $Sender, $PhpMailer],
            ['send'],
        ], $calls);
    }

    /** @return array<string, array{bool}> */
    public static function sendPaths(): array
    {
        return [
            'direct' => [false],
            'queue' => [true],
        ];
    }
}
