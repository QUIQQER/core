<?php

namespace QUI\Events\Groups;

use QUI\Groups\Group;

final readonly class GroupSaveEvent
{
    public function __construct(public Group $Group)
    {
    }
}
