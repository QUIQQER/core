<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final readonly class SiteActivateEvent
{
    public function __construct(public Site $Site)
    {
    }
}
