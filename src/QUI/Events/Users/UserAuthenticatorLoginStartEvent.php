<?php

namespace QUI\Events\Users;

use QUI\Users\AuthenticatorInterface;

final readonly class UserAuthenticatorLoginStartEvent
{
    public function __construct(
        public false | string | int $userId,
        public AuthenticatorInterface | string $Authenticator
    ) {
    }
}
