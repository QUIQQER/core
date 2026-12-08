<?php

namespace QUI\Events\Setup;

use QUI\Interfaces\System\SystemOutput;

final readonly class SetupAllEndEvent
{
    public function __construct(public SystemOutput $Output)
    {
    }
}
