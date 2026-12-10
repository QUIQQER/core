<?php

namespace QUI\Events\Projects;

use QUI\Projects\Project;

final readonly class SiteDeleteEvent
{
    public function __construct(
        public int $siteId,
        public Project $Project
    ) {
    }
}
