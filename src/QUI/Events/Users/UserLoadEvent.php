<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;

final readonly class UserLoadEvent
{
    public function __construct(public User $User)
    {
    }
}
