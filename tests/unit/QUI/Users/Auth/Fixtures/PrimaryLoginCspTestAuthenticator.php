<?php

namespace QUI\Users\Auth\Fixtures;

use QUI\Users\Auth\LoginContentSecurityPolicyProviderInterface;
use QUI\Users\Auth\QUIQQER;

class PrimaryLoginCspTestAuthenticator extends QUIQQER implements LoginContentSecurityPolicyProviderInterface
{
    public static function getLoginContentSecurityPolicySources(): array
    {
        return [
            'script-src' => [
                'https://login.example.test/gsi/client',
                'HTTPS://LOGIN.EXAMPLE.TEST:443/gsi/client',
                'https://*.example.test',
                'https:',
                'http://login.example.test',
                'https://user@login.example.test',
                'https://login.example.test/sdk.js?version=1',
                'https://login.example.test/sdk.js#section',
                'https://login.example.test;script-src',
                'https://login.example.test,script-src',
                'https://login.example.test https://other.example.test',
                "https://login.example.test/\r\n",
                "'unsafe-inline'"
            ],
            'style-src' => ['https://login.example.test/gsi/'],
            'font-src' => ['data:'],
            'default-src' => ['https://login.example.test'],
            'frame-ancestors' => ['https://login.example.test']
        ];
    }
}
