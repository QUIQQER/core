<?php

namespace QUI\Events\Users;

use QUI\Users\AuthenticatorInterface;
use QUI\Users\Exception;

final readonly class UserLoginErrorEvent
{
    public function __construct(
        public false | string | int $userId,
        public Exception $Exception,
        public AuthenticatorInterface | string | null $Authenticator
    ) {
    }
}
