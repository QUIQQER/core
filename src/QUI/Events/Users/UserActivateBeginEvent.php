<?php

namespace QUI\Events\Users;

final readonly class UserActivateBeginEvent
{
    public function __construct(
        public int | string $userId,
        public int | string | null $permissionUserId
    ) {
    }
}
