<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final readonly class SiteMoveBeforeEvent
{
    public function __construct(
        public Site $Site,
        public int $previousParentId
    ) {
    }
}
