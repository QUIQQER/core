<?php

namespace QUI\Events\Users;

use QUI\Exception;

final readonly class UserCliLoginErrorEvent
{
    public function __construct(
        public ?string $username,
        public ?Exception $Exception
    ) {
    }
}
