<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final readonly class SiteCheckDeactivateEvent
{
    public function __construct(public Site $Site)
    {
    }
}
