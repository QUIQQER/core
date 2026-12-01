<?php

namespace QUI\Users\Auth\Fixtures;

use QUI\Users\Auth\LoginContentSecurityPolicyProviderInterface;
use QUI\Users\Auth\QUIQQER;

class SecondaryLoginCspTestAuthenticator extends QUIQQER implements LoginContentSecurityPolicyProviderInterface
{
    public function isPrimaryAuthentication(): bool
    {
        return false;
    }

    public static function getLoginContentSecurityPolicySources(): array
    {
        return [
            'script-src' => ['https://login.example.test/gsi/client', 'https://factor.example.test/sdk.js'],
            'connect-src' => ['https://factor.example.test:8443']
        ];
    }
}
