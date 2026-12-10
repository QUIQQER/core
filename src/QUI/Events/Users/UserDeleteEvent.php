<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;

final readonly class UserDeleteEvent
{
    public function __construct(public User $User)
    {
    }
}
