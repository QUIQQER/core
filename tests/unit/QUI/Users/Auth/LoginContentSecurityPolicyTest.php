<?php

namespace QUI\Users\Auth;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use QUI;
use QUI\Users\Auth\Fixtures\PrimaryLoginCspTestAuthenticator;
use QUI\Users\Auth\Fixtures\SecondaryLoginCspTestAuthenticator;

require_once __DIR__ . '/Fixtures/PrimaryLoginCspTestAuthenticator.php';
require_once __DIR__ . '/Fixtures/SecondaryLoginCspTestAuthenticator.php';

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class LoginContentSecurityPolicyTest extends TestCase
{
    /**
     * @return array<string, array{int, bool, bool, array<string, list<string>>}>
     */
    public static function frontendConfigurations(): array
    {
        $primarySources = [
            'script-src' => ['https://login.example.test/gsi/client'],
            'style-src' => ['https://login.example.test/gsi/']
        ];

        $primaryAndSecondarySources = [
            'script-src' => ['https://login.example.test/gsi/client', 'https://factor.example.test/sdk.js'],
            'style-src' => ['https://login.example.test/gsi/'],
            'connect-src' => ['https://factor.example.test:8443']
        ];

        return [
            'password login only' => [0, false, false, []],
            'second factor mode off' => [0, true, true, $primarySources],
            'second factor provider inactive' => [1, true, false, $primarySources],
            'mandatory second factor' => [1, true, true, $primaryAndSecondarySources],
            'optional second factor' => [2, true, true, $primaryAndSecondarySources]
        ];
    }

    /**
     * @param array<string, list<string>> $expectedSources
     */
    #[DataProvider('frontendConfigurations')]
    public function testCollectsOnlyAllowedSourcesFromEnabledFrontendAuthenticators(
        int $secondaryMode,
        bool $primaryActive,
        bool $secondaryActive,
        array $expectedSources
    ): void {
        $Config = QUI::getConfig('etc/conf.ini.php');
        $Config->setSection('auth_frontend', [
            QUIQQER::class => 1,
            PrimaryLoginCspTestAuthenticator::class => (int)$primaryActive
        ]);
        $Config->setSection('auth_frontend_secondary', [
            SecondaryLoginCspTestAuthenticator::class => (int)$secondaryActive
        ]);
        $Config->setSection('auth_backend', [PrimaryLoginCspTestAuthenticator::class => 1]);
        $Config->set('auth_settings', 'secondary_frontend', $secondaryMode);

        $Handler = $this->getMockBuilder(Handler::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getAvailableAuthenticators'])
            ->getMock();
        $Handler->method('getAvailableAuthenticators')->willReturn([
            QUIQQER::class,
            PrimaryLoginCspTestAuthenticator::class,
            SecondaryLoginCspTestAuthenticator::class
        ]);

        self::assertSame($expectedSources, $Handler->getFrontendLoginContentSecurityPolicySources());
    }
}
