<?php

namespace QUI\Events\System;

use QUI\System\Console\Tools\MigrationV2;

final readonly class QuiqqerMigrationV2Event
{
    public function __construct(public MigrationV2 $Tool)
    {
    }
}
