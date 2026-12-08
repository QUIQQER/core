<?php

namespace QUI\Users;

use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use QUI;
use QUI\Events\Manager as EventsManager;
use QUI\Events\Users\UserActivateBeginEvent;
use QUI\Events\Users\UserChangePasswordBeforeEvent;
use QUI\Events\Users\UserChangePasswordEvent;
use QUI\Groups\Manager as GroupManager;
use QUI\Interfaces\Users\User as UserInterface;
use ReflectionClass;
use ReflectionProperty;

class UserTest extends TestCase
{
    private ?GroupManager $originalGroupManager;

    protected function setUp(): void
    {
        $this->originalGroupManager = QUI::$Groups;
    }

    protected function tearDown(): void
    {
        QUI::$Groups = $this->originalGroupManager;
    }

    public function testPasswordChangeDispatchesOnlyTheUserIdBeforeAndAfterUpdating(): void
    {
        $calls = [];
        $User = $this->createPartialMock(User::class, [
            'getUUID', 'checkEditPermission', 'checkPassword', 'updatePassword',
        ]);
        $User->method('getUUID')->willReturn('test-user');
        $User->method('checkEditPermission')->willReturn(true);
        $User->expects(self::once())->method('checkPassword')->with('old-fixture-password')->willReturn(true);
        $User->expects(self::once())->method('updatePassword')->with('new-fixture-password')->willReturnCallback(
            static function () use (&$calls): void {
                $calls[] = ['updatePassword'];
            }
        );

        $Events = $this->createPartialMock(EventsManager::class, ['fireEvent']);
        $Events->expects(self::exactly(2))->method('fireEvent')->willReturnCallback(
            static function (string $name, array $arguments) use (&$calls): array {
                $calls[] = [$name, $arguments];

                return [];
            }
        );
        $typedListener = static function (UserChangePasswordBeforeEvent | UserChangePasswordEvent $Event) use (
            &$calls
        ): void {
            $calls[] = [$Event::class, (array)$Event];
        };
        $Events->addListener(UserChangePasswordBeforeEvent::class, $typedListener);
        $Events->addListener(UserChangePasswordEvent::class, $typedListener);

        $OriginalEvents = QUI::$Events;
        QUI::$Events = $Events;

        try {
            $User->changePassword('new-fixture-password', 'old-fixture-password');
        } finally {
            QUI::$Events = $OriginalEvents;
        }

        self::assertSame([
            ['userChangePasswordBefore', [$User, 'new-fixture-password', 'old-fixture-password']],
            [UserChangePasswordBeforeEvent::class, ['userId' => 'test-user']],
            ['updatePassword'],
            ['userChangePassword', [$User, 'new-fixture-password', 'old-fixture-password']],
            [UserChangePasswordEvent::class, ['userId' => 'test-user']],
        ], $calls);
    }

    public function testActivationBeginDispatchesUserIdsBeforeCheckingTheCode(): void
    {
        $calls = [];
        $User = $this->createPartialMock(User::class, ['getUUID', 'isActive', 'getAttribute']);
        $User->method('getUUID')->willReturn('test-user');
        $User->method('isActive')->willReturn(false);
        $User->expects(self::once())->method('getAttribute')->with('activation')->willReturnCallback(
            static function () use (&$calls): string {
                $calls[] = ['checkCode'];

                return 'expected-fixture-code';
            }
        );
        $PermissionUser = $this->createStub(UserInterface::class);
        $PermissionUser->method('getUUID')->willReturn('permission-user');

        $Events = $this->createPartialMock(EventsManager::class, ['fireEvent']);
        $Events->expects(self::once())->method('fireEvent')->willReturnCallback(
            static function (string $name, array $arguments) use (&$calls): array {
                $calls[] = [$name, $arguments];

                return [];
            }
        );
        $Events->addListener(
            UserActivateBeginEvent::class,
            static function (UserActivateBeginEvent $Event) use (&$calls): void {
                $calls[] = [$Event::class, (array)$Event];
            }
        );

        $OriginalEvents = QUI::$Events;
        QUI::$Events = $Events;

        try {
            $User->activate('wrong-fixture-code', $PermissionUser);
            self::fail('An invalid activation code must be rejected.');
        } catch (Exception $Exception) {
            self::assertSame(
                QUI::getLocale()->get('quiqqer/core', 'exception.lib.user.activation.wrong.code'),
                $Exception->getMessage()
            );
        } finally {
            QUI::$Events = $OriginalEvents;
        }

        self::assertSame([
            ['userActivateBegin', [$User, 'wrong-fixture-code', $PermissionUser]],
            [UserActivateBeginEvent::class, ['userId' => 'test-user', 'permissionUserId' => 'permission-user']],
            ['checkCode'],
        ], $calls);
    }

    public function testGetGroupsDoesNotResolveEmptyGroupIds(): void
    {
        $GroupManager = $this->createMock(GroupManager::class);
        $GroupManager->expects(self::never())->method('get');
        QUI::$Groups = $GroupManager;

        $Reflection = new ReflectionClass(User::class);
        $User = $Reflection->newInstanceWithoutConstructor();
        $GroupsProperty = new ReflectionProperty(User::class, 'groups');
        $GroupsProperty->setValue($User, ', ,');

        self::assertSame([], $User->getGroups());
    }

    public function testStandardAddressDoesNotTreatOtherUserExceptionsAsMissingAddress(): void
    {
        $Failure = new Exception('Address initialization failed');
        $User = $this->getMockBuilder(User::class)
            ->disableOriginalConstructor()
            ->onlyMethods([
                'getAddress',
                'getAddressList'
            ])
            ->getMock();
        (new ReflectionProperty(User::class, 'settings'))->setValue($User, ['address' => 'stored-reference']);
        $User->expects(self::once())->method('getAddress')->with('stored-reference')->willThrowException($Failure);
        $User->expects(self::never())->method('getAddressList');

        try {
            $User->getStandardAddress();
            self::fail('Only a missing address may trigger the standard address fallback.');
        } catch (Exception $Exception) {
            self::assertSame($Failure, $Exception);
        }
    }

    public function testDatabaseFailureRemainsWrappedWithoutTryingStandardAddressFallback(): void
    {
        $User = $this->getMockBuilder(User::class)
            ->disableOriginalConstructor()
            ->onlyMethods([
                'getUUID',
                'getAddressList'
            ])
            ->getMock();
        $User->method('getUUID')->willReturn('test-user');
        $User->expects(self::never())->method('getAddressList');
        (new ReflectionProperty(User::class, 'settings'))->setValue($User, ['address' => 'stored-reference']);

        $ConnectionProperty = new ReflectionProperty(QUI::class, 'QueryBuilder');
        $PreviousConnection = $ConnectionProperty->getValue();
        $Connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true
        ]);
        $ConnectionProperty->setValue(null, $Connection);

        try {
            $User->getStandardAddress();
            self::fail('Database errors must not trigger the standard address fallback.');
        } catch (Exception $Exception) {
            self::assertNotInstanceOf(AddressNotFoundException::class, $Exception);
            self::assertSame(404, $Exception->getCode());
            self::assertSame(
                QUI::getLocale()->get(
                    'quiqqer/core',
                    'exception.lib.user.address.not.found',
                    [
                        'addressId' => 'stored-reference',
                        'userId' => 'test-user'
                    ]
                ),
                $Exception->getMessage()
            );
            self::assertSame('stored-reference', $User->getAttribute('address'));
        } finally {
            $ConnectionProperty->setValue(null, $PreviousConnection);
            $Connection->close();
        }
    }
}
