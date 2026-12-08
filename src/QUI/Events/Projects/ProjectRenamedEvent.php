<?php

namespace QUI\Events\Projects;

use QUI\Projects\Project;

final readonly class ProjectRenamedEvent
{
    public function __construct(
        public Project $Project,
        public string $oldName,
        public string $newName
    ) {
    }
}
