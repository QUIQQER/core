<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;
use QUI\Interfaces\Users\User;

final readonly class SiteSaveEvent
{
    public function __construct(
        public Site $Site,
        public ?User $SaveUser
    ) {
    }
}
