<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;

final class UserGetBySessionEvent
{
    public function __construct(private ?User $User = null)
    {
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
