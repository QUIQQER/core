<?php

namespace QUI\Events\Groups;

use QUI\Groups\Group;

final readonly class GroupDeleteEvent
{
    public function __construct(public Group $Group)
    {
    }
}
