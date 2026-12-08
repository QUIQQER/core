<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final readonly class SiteCreateChildEndEvent
{
    public function __construct(public Site $Child)
    {
    }
}
