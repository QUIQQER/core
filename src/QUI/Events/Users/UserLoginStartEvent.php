<?php

namespace QUI\Events\Users;

final readonly class UserLoginStartEvent
{
    public function __construct(public false | string | int $userId)
    {
    }
}
