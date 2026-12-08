<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;

final readonly class UserActivateEvent
{
    public function __construct(
        public User $User,
        public ?User $PermissionUser
    ) {
    }
}
