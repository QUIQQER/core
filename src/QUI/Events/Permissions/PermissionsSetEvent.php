<?php

namespace QUI\Events\Permissions;

use QUI\Groups\Group;
use QUI\Interfaces\Users\User;

final readonly class PermissionsSetEvent
{
    /**
     * @param array<array-key, mixed> $permissions
     */
    public function __construct(
        public Group | User $Subject,
        public array $permissions
    ) {
    }
}
