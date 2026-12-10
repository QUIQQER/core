<?php

namespace QUI\Events\Groups;

use QUI\Groups\Group;

final readonly class GroupSaveBeginEvent
{
    public function __construct(public Group $Group)
    {
    }
}
