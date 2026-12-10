<?php

namespace QUI\Events\Users;

final readonly class UserChangePasswordBeforeEvent
{
    public function __construct(public int | string $userId)
    {
    }
}
