<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;

final readonly class UserLoginEvent
{
    public function __construct(public User $User)
    {
    }
}
