<?php

namespace QUI\Events\Groups;

use QUI\Groups\Group;

final readonly class SetParentEvent
{
    public function __construct(
        public Group $Group,
        public Group $Parent
    ) {
    }
}
