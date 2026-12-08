<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;

final class UserGetEvent
{
    public function __construct(
        public readonly int | string $id,
        private ?User $User = null
    ) {
    }

    public function getUser(): ?User
    {
        return $this->User;
    }

    public function setUser(?User $User): void
    {
        $this->User = $User;
    }
}
