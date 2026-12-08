<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;

final readonly class UserDeactivateEvent
{
    public function __construct(public User $User)
    {
    }
}
