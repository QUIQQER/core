<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final readonly class SiteCreateChildEvent
{
    public function __construct(
        public int $childId,
        public Site $Parent
    ) {
    }
}
