<?php

namespace QUI\Events\Projects;

use QUI\Projects\Project;

final readonly class ProjectConfigSaveBeforeEvent
{
    /**
     * @param array<array-key, mixed> $params
     */
    public function __construct(
        public Project $Project,
        public array $params
    ) {
    }
}
