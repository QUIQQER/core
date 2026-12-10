<?php

namespace QUI\Events\Users;

final readonly class UserChangePasswordEvent
{
    public function __construct(public int | string $userId)
    {
    }
}
