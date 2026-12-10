<?php

namespace QUI\Events\Groups;

use QUI\Groups\Group;

final readonly class GroupDeactivateEvent
{
    public function __construct(public Group $Group)
    {
    }
}
