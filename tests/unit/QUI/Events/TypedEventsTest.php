<?php

namespace QUI\Events;

use ArrayObject;
use IteratorAggregate;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\StoppableEventInterface;
use QUI;
use QUI\Config;
use QUI\Events\Http\OutputParseBeginEvent;
use QUI\Events\Http\OutputParseEndEvent;
use QUI\Events\Packages\PackageUpdateEvent;
use QUI\Output;
use QUI\Package\Package;
use QUI\Upload\MobileUpload\Form;
use RuntimeException;
use stdClass;

class TypedEventsTest extends TestCase
{
    private ?Config $OriginalConfig;

    private ?Manager $OriginalEvents;

    protected function setUp(): void
    {
        $this->OriginalConfig = QUI::$Conf;
        $this->OriginalEvents = QUI::$Events;
        QUI::$Conf = null;
        QUI::$Events = null;
    }

    protected function tearDown(): void
    {
        QUI::$Conf = $this->OriginalConfig;
        QUI::$Events = $this->OriginalEvents;
    }

    public function testGlobalDispatcherReturnsEventWithoutListeners(): void
    {
        $Events = QUI::getEvents();
        $Event = new stdClass();

        self::assertInstanceOf(EventDispatcherInterface::class, $Events);
        self::assertSame([], iterator_to_array($Events->getListenersForEvent($Event), false));
        self::assertFalse($Events->hasListenersForEvent($Event));
        self::assertSame($Event, $Events->dispatch($Event));
    }

    public function testListenerPriorityAndRemovalUseTheExactRegistrationType(): void
    {
        $Events = QUI::getEvents();
        $listener = static function (IteratorAggregate $Event): void {
            self::assertInstanceOf(ArrayObject::class, $Event);
            $Event->append('listener');
        };

        self::assertNull($Events->getListenerPriority(ArrayObject::class, $listener));
        $Events->removeListener(ArrayObject::class, $listener);

        $Events->addListener(IteratorAggregate::class, $listener);
        self::assertNull($Events->getListenerPriority(ArrayObject::class, $listener));

        $Events->addListener(ArrayObject::class, $listener, 20);
        $Events->addListener(ArrayObject::class, $listener, -5);
        self::assertSame(-5, $Events->getListenerPriority(ArrayObject::class, $listener));
        self::assertSame(0, $Events->getListenerPriority(IteratorAggregate::class, $listener));
        self::assertSame(['listener', 'listener', 'listener'], $Events->dispatch(new ArrayObject())->getArrayCopy());

        $Events->removeListener(ArrayObject::class, $listener);
        $Events->removeListener(ArrayObject::class, $listener);
        self::assertNull($Events->getListenerPriority(ArrayObject::class, $listener));
        self::assertSame(['listener'], $Events->dispatch(new ArrayObject())->getArrayCopy());
    }

    public function testRemovalDistinguishesInstancesOfTheSameListenerClass(): void
    {
        $Events = QUI::getEvents();
        $First = new class {
            public function append(ArrayObject $Event): void
            {
                $Event->append($this);
            }
        };
        $Second = clone $First;

        $Events->addListener(ArrayObject::class, [$First, 'append'], 10);
        $Events->addListener(ArrayObject::class, $Second->append(...), 10);
        self::assertSame(10, $Events->getListenerPriority(ArrayObject::class, $First->append(...)));

        $Events->removeListener(ArrayObject::class, $First->append(...));
        self::assertNull($Events->getListenerPriority(ArrayObject::class, [$First, 'append']));
        self::assertSame([$Second], $Events->dispatch(new ArrayObject())->getArrayCopy());
    }

    public function testDispatchMatchesClassParentAndInterfaceInPriorityAndRegistrationOrder(): void
    {
        $Events = QUI::getEvents();
        $Event = new class extends ArrayObject {
        };

        $interfaceListener = static function (IteratorAggregate $event): void {
            self::assertInstanceOf(ArrayObject::class, $event);
            $event->append('interface');
        };
        $classListener = static function (ArrayObject $event): object {
            $event->append('class');

            return new stdClass();
        };
        $parentListener = static function (ArrayObject $event): void {
            $event->append('parent');
        };
        $unrelatedListener = static function (stdClass $event): void {
            self::fail('An unrelated listener was invoked');
        };

        $Events->addListener(IteratorAggregate::class, $interfaceListener);
        $Events->addListener($Event::class, $classListener);
        $Events->addListener(ArrayObject::class, $parentListener, -10);
        $Events->addListener(stdClass::class, $unrelatedListener);

        self::assertSame(
            [$parentListener, $interfaceListener, $classListener],
            iterator_to_array($Events->getListenersForEvent($Event), false)
        );
        self::assertTrue($Events->hasListenersForEvent($Event));
        self::assertFalse($Events->hasListenersForEvent(new \DateTimeImmutable()));
        self::assertSame([], $Event->getArrayCopy());

        self::assertSame($Event, $Events->dispatch($Event));
        self::assertSame(['parent', 'interface', 'class'], $Event->getArrayCopy());

        $Events->removeListener($Event::class, $classListener);
        self::assertSame(
            [$parentListener, $interfaceListener],
            iterator_to_array($Events->getListenersForEvent($Event), false)
        );
    }

    public function testDispatchSkipsListenersWhenPropagationStops(): void
    {
        $Events = QUI::getEvents();
        $stopped = true;
        $listenerCalls = 0;
        $Event = $this->createMock(StoppableEventInterface::class);
        $Event->method('isPropagationStopped')->willReturnCallback(static function () use (&$stopped): bool {
            return $stopped;
        });

        $stopPropagation = static function (StoppableEventInterface $event) use (&$listenerCalls, &$stopped): void {
            $listenerCalls++;
            $stopped = true;
        };
        $Events->addListener(StoppableEventInterface::class, $stopPropagation);
        $Events->addListener(StoppableEventInterface::class, static function (StoppableEventInterface $event): void {
            self::fail('Propagation continued after stopping');
        });

        self::assertSame($Event, $Events->dispatch($Event));
        self::assertSame(0, $listenerCalls);

        $stopped = false;

        self::assertSame($Event, $Events->dispatch($Event));
        self::assertSame(1, $listenerCalls);
    }

    public function testDispatchPropagatesOriginalExceptionAndStopsInvokingListeners(): void
    {
        $Events = QUI::getEvents();
        $Failure = new RuntimeException('Listener failed');

        $Events->addListener(stdClass::class, static function (stdClass $event) use ($Failure): void {
            throw $Failure;
        });
        $Events->addListener(stdClass::class, static function (stdClass $event): void {
            self::fail('Dispatch continued after a listener failed');
        });

        try {
            $Events->dispatch(new stdClass());
            self::fail('Dispatch returned instead of propagating the listener exception');
        } catch (RuntimeException $exception) {
            self::assertSame($Failure, $exception);
        }
    }

    public function testTypedDispatchAndLegacyDispatchUseTheirOwnListeners(): void
    {
        $Events = QUI::getEvents();
        $calls = [];

        $Events->addEvent('onFireEvent', static function (string $event) use (&$calls): void {
            $calls[] = $event;
        });
        $Events->addEvent('onLegacy', static function (string &$value): void {
            $value = 'updated';
        });
        $Events->addListener(stdClass::class, static function (stdClass $event) use (&$calls): void {
            $calls[] = 'typed';
        });

        $value = 'initial';
        $Events->fireEvent('onLegacy', [&$value]);
        $Events->dispatch(new stdClass());

        self::assertSame('updated', $value);
        self::assertSame(['onLegacy', 'typed'], $calls);
    }

    public function testPackageUpdateDispatchesTheTypedEventAfterBothLegacyHooks(): void
    {
        $Package = $this->getMockBuilder(Package::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getName'])
            ->getMock();
        $Package->method('getName')->willReturn('vendor/example');

        $Events = QUI::getEvents();
        $calls = [];

        $Events->addEvent('onPackageUpdate', static function (Package $UpdatedPackage) use (&$calls): void {
            $calls[] = ['global', $UpdatedPackage];
        });
        $Events->addEvent('onPackageUpdate-vendor/example', static function (Package $UpdatedPackage) use (&$calls): void {
            $calls[] = ['package', $UpdatedPackage];
        });
        $Events->addListener(PackageUpdateEvent::class, static function (PackageUpdateEvent $Event) use (&$calls): void {
            $calls[] = ['typed', $Event->Package];
        });

        $Package->onUpdate();

        self::assertSame([
            ['global', $Package],
            ['package', $Package],
            ['typed', $Package]
        ], $calls);
    }

    public function testOutputParseReadsBackChangesFromLegacyAndTypedListeners(): void
    {
        $Events = QUI::getEvents();
        $Events->addEvent('onOutputParseBegin', static function (string &$content): void {
            $content .= ' legacy-begin';
        });
        $Events->addListener(OutputParseBeginEvent::class, static function (OutputParseBeginEvent $Event): void {
            $Event->setContent($Event->getContent() . ' typed-begin');
        });
        $Events->addEvent('onOutputParseEnd', static function (string &$content): void {
            $content .= ' legacy-end';
        });
        $Events->addListener(OutputParseEndEvent::class, static function (OutputParseEndEvent $Event): void {
            $Event->setContent($Event->getContent() . ' typed-end');
        });

        self::assertSame(
            'content legacy-begin typed-begin legacy-end typed-end',
            (new Output())->parse('content')
        );
    }

    public function testMobileUploadFormAlsoReadsBackTheTypedOutputParseEndResult(): void
    {
        $Events = QUI::getEvents();
        $Events->addEvent('onOutputParseEnd', static function (string &$content): void {
            $content .= ' legacy-form';
        });
        $Events->addListener(OutputParseEndEvent::class, static function (OutputParseEndEvent $Event): void {
            self::assertStringContainsString('legacy-form', $Event->getContent());
            $Event->setContent($Event->getContent() . ' typed-form');
        });

        self::assertStringEndsWith('</form> legacy-form typed-form', Form::render());
    }
}
