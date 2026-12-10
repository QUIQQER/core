<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;
use QUI\Users\Address;

final readonly class UserAddressSaveBeginEvent
{
    public function __construct(
        public Address $Address,
        public User $User
    ) {
    }
}
