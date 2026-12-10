<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final readonly class SiteMoveEvent
{
    public function __construct(
        public Site $Site,
        public int $parentId
    ) {
    }
}
